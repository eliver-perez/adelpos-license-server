<?php
declare(strict_types=1);
namespace AdelPos\License\Tests\Unit;

use AdelPos\License\Tests\ContractSchemas;
use AdelPos\License\Tests\NativeStackFixture;
use PHPUnit\Framework\TestCase;

/**
 * Compatibilidad del contrato V1.1 (sección 13): el verificador de referencia de la etiqueta v1.0.0, el
 * que pudo copiar una versión de AD-EL POS que solo conoce la 1.0, acepta las licencias 1.1, con y sin
 * ADEL POS Cloud. Si algún día las rechaza, hay que detenerse y consultar al propietario: rompería a las
 * instalaciones 1.0.
 *
 * El verificador se saca de la etiqueta con «git archive», se corre con Go sin red en una carpeta temporal
 * y la carpeta se borra al terminar. Las licencias son las de «legacy_compatibility» en
 * contracts/v1/fixtures/vectors.json.
 */
final class LegacyVerifierCompatibilityTest extends TestCase
{
	private const TAG = 'v1.0.0';

	/** Sin red y sin dependencias externas: solo la biblioteca estándar de Go. */
	private const GO_ENVIRONMENT = [
		'GOFLAGS' => '-mod=mod',
		'GOPROXY' => 'off',
		'GOSUMDB' => 'off',
		'GOTOOLCHAIN' => 'local',
	];

	private ?string $directory = null;

	private static function root(): string
	{
		return dirname(__DIR__, 2);
	}

	/** @return array{0: int, 1: string} Código de salida y salida completa de un comando. */
	private static function command(array $command, array $environment = []): array
	{
		$process = proc_open(
			$command,
			[0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']],
			$pipes,
			self::root(),
			$environment + getenv(),
		);
		fclose($pipes[0]);
		$output = stream_get_contents($pipes[1]) . stream_get_contents($pipes[2]);
		fclose($pipes[1]);
		fclose($pipes[2]);
		return [proc_close($process), $output];
	}

	protected function setUp(): void
	{
		if (self::command(['go', 'version'])[0] !== 0) {
			self::markTestSkipped('Requiere Go para ejecutar el verificador de la etiqueta ' . self::TAG . '.');
		}
		$tag = self::command(['git', '-C', self::root(), 'rev-parse', '--verify', '--quiet', 'refs/tags/' . self::TAG]);
		if ($tag[0] !== 0) {
			self::markTestSkipped('Requiere la etiqueta ' . self::TAG . ' en el repositorio de git.');
		}
		$this->directory = sys_get_temp_dir() . '/adelpos-legacy-verifier-' . bin2hex(random_bytes(6));
		mkdir($this->directory, 0700);
	}

	protected function tearDown(): void
	{
		if ($this->directory !== null) {
			NativeStackFixture::remove($this->directory);
		}
	}

	public function testTheVerifierOfVersion100AcceptsTheLicensesOfVersion11(): void
	{
		$verifier = $this->extractLegacyVerifier();
		// Los archivos de prueba como objetos, para que un «{}» siga siendo un objeto al volver a escribirlos.
		$vectors = json_decode(
			file_get_contents(ContractSchemas::directory() . '/fixtures/vectors.json'),
			false,
			512,
			JSON_THROW_ON_ERROR,
		);
		$legacy = $vectors->legacy_compatibility;
		self::assertSame(self::TAG, $legacy->tag);
		$licenses = [];
		foreach ([...$vectors->feature_licenses, ...$vectors->feature_edge_licenses] as $license) {
			$licenses[$license->name] = $license;
		}
		$accepted = array_map(fn(string $name): object => $licenses[$name], $legacy->accepted_licenses);

		// Todas las licencias 1.1 que el servidor puede firmar están en la lista: con y sin «cloud».
		self::assertSame(
			array_column($vectors->feature_licenses, 'name'),
			array_values(array_intersect($legacy->accepted_licenses, array_column($vectors->feature_licenses, 'name'))),
		);
		$withCloud = array_filter(
			$accepted,
			fn(object $license): bool => $license->content->schema_version === '1.1' &&
				isset($license->content->features->cloud),
		);
		$withoutCloud = array_filter(
			$accepted,
			fn(object $license): bool => $license->content->schema_version === '1.1' &&
				!isset($license->content->features->cloud),
		);
		self::assertNotEmpty($withCloud);
		self::assertNotEmpty($withoutCloud);

		[$status, $output] = $this->runLegacy($verifier, 'compatibility', $accepted, $legacy->rejected_licenses);
		self::assertSame(0, $status, $output);
		self::assertStringContainsString(
			sprintf(
				'OK: %d licencias, %d casos negativos, 0 casos de revisión, 0 estados temporales, ' .
					'0 pruebas de posesión y 0 solicitudes .licreq.',
				count($accepted),
				count($legacy->rejected_licenses),
			),
			$output,
		);

		// Control: la prueba sí detecta un rechazo. Con un bit de la firma cambiado en una sola licencia, el
		// mismo verificador falla y dice cuál.
		$altered = $accepted;
		$altered[0] = clone $altered[0];
		$altered[0]->jws = self::alterSignature($altered[0]->jws);
		[$status, $output] = $this->runLegacy($verifier, 'control', $altered, []);
		self::assertSame(1, $status, $output);
		self::assertStringContainsString('licencia ' . $altered[0]->name . ': se rechazó (invalid_signature)', $output);
	}

	/** Saca contracts/v1/verify/ de la etiqueta a la carpeta temporal y devuelve su ruta. */
	private function extractLegacyVerifier(): string
	{
		$archive = $this->directory . '/verify.tar';
		[$status, $output] = self::command([
			'git',
			'-C',
			self::root(),
			'archive',
			'--format=tar',
			'--output=' . $archive,
			self::TAG,
			'contracts/v1/verify',
		]);
		self::assertSame(0, $status, $output);
		(new \PharData($archive))->extractTo($this->directory . '/source');
		$verifier = $this->directory . '/source/contracts/v1/verify';
		// Es el verificador de la 1.0: solo lee archivos de prueba de esa versión.
		self::assertStringContainsString(
			'fixtures.Version != "1.0"',
			(string) file_get_contents($verifier . '/main.go'),
		);
		return $verifier;
	}

	/**
	 * Escribe, con el formato que lee el verificador de la 1.0, un vectors.json con esas licencias como
	 * licencias válidas (cada una con su archivo .lic) y esos rechazos como casos negativos, y lo corre.
	 *
	 * @return array{0: int, 1: string}
	 */
	private function runLegacy(string $verifier, string $name, array $licenses, array $rejected): array
	{
		$vectors = json_decode(
			file_get_contents(ContractSchemas::directory() . '/fixtures/vectors.json'),
			false,
			512,
			JSON_THROW_ON_ERROR,
		);
		$folder = $this->directory . '/' . $name;
		mkdir($folder . '/licenses', 0700, true);
		foreach ($licenses as $license) {
			file_put_contents($folder . '/licenses/' . $license->name . '.lic', $license->jws);
		}
		$negative = [];
		foreach ($rejected as $case) {
			$negative[] = [
				'name' => $case->name,
				'jws' => $case->jws,
				'verifier' => ['environment' => 'test', 'installation' => 'installation-fixture-a'],
				'expected_error' => $case->expected_error,
			];
		}
		$set = [
			'fixture_version' => '1.0',
			'signing_keys' => $vectors->signing_keys,
			'installations' => $vectors->installations,
			'licenses' => array_values($licenses),
			'negative_licenses' => $negative,
			'revision_cases' => [],
			'temporal_states' => [],
			'proofs' => [],
			'offline_requests' => [],
		];
		file_put_contents(
			$folder . '/vectors.json',
			json_encode(
				$set,
				JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR,
			),
		);
		return self::command(['go', 'run', '-C', $verifier, '.', $folder . '/vectors.json'], self::GO_ENVIRONMENT);
	}

	private static function alterSignature(string $jws): string
	{
		[$header, $content, $signature] = explode('.', $jws);
		$bytes = sodium_base642bin($signature, SODIUM_BASE64_VARIANT_URLSAFE_NO_PADDING);
		$bytes[0] = chr(ord($bytes[0]) ^ 1);
		return $header . '.' . $content . '.' . sodium_bin2base64($bytes, SODIUM_BASE64_VARIANT_URLSAFE_NO_PADDING);
	}
}
