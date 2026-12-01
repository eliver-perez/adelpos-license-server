<?php
declare(strict_types=1);
namespace AdelPos\License\Tests\Integration;

use AdelPos\License\Tests\MySqlFixture;
use PHPUnit\Framework\TestCase;

/**
 * Correcciones del primer despliegue (etapa 6, Fase 1): bin/configure.php pide dos veces la contraseña de la
 * cuenta de la aplicación y prueba la conexión antes de escribir (1.2), y los comandos explican sin secretos que
 * MySQL rechazó la contraseña o que no se pudo conectar (1.3).
 */
final class ConsoleCommandsTest extends TestCase
{
	private MySqlFixture $fixture;

	/** @var list<string> */
	private array $files = [];

	protected function setUp(): void
	{
		if (!getenv('TEST_MYSQL_DSN')) {
			self::markTestSkipped('Requires isolated MySQL 8.');
		}
		$this->fixture = new MySqlFixture();
	}

	protected function tearDown(): void
	{
		foreach ($this->files as $file) {
			if (is_file($file)) {
				unlink($file);
			}
		}
		if (isset($this->fixture)) {
			$this->fixture->destroy();
		}
	}

	private function temporary(string $name): string
	{
		$path = sys_get_temp_dir() . '/adelpos-license-console-' . bin2hex(random_bytes(6)) . '-' . $name;
		$this->files[] = $path;
		return $path;
	}

	/**
	 * Corre bin/configure.php con una terminal de verdad (pty) en la entrada, porque pide la contraseña sin
	 * mostrarla, y le escribe las respuestas.
	 *
	 * @param list<string> $answers
	 * @return array{0: int, 1: string}
	 */
	private function configure(array $arguments, array $answers): array
	{
		$process = proc_open(
			[PHP_BINARY, dirname(__DIR__, 2) . '/bin/configure.php', ...$arguments],
			[0 => ['pty'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']],
			$pipes,
			dirname(__DIR__, 2),
		);
		self::assertIsResource($process);
		foreach ($answers as $answer) {
			// Cada respuesta después de que el comando la pidió: la terminal sin eco ya está lista.
			usleep(400000);
			fwrite($pipes[0], $answer . "\n");
		}
		$output = stream_get_contents($pipes[1]);
		$error = stream_get_contents($pipes[2]);
		fclose($pipes[0]);
		fclose($pipes[1]);
		fclose($pipes[2]);
		return [proc_close($process), $output . $error];
	}

	/** @return list<string> */
	private function arguments(string $output, ?string $dsn = null): array
	{
		return [
			'--env=development',
			'--license-environment=test',
			'--url=http://127.0.0.1:8088',
			'--dsn=' . ($dsn ?? $this->fixture->values['DB_DSN']),
			'--user=' . $this->fixture->values['DB_USER'],
			'--output=' . $output,
		];
	}

	public function testConfigureAsksTwiceAndTestsTheConnectionBeforeWriting(): void
	{
		$password = $this->fixture->values['DB_PASSWORD'];
		$output = $this->temporary('config.php');
		// La contraseña correcta, dos veces: escribe la configuración con ella.
		[$status, $message] = $this->configure($this->arguments($output), [$password, $password]);
		self::assertSame(0, $status, $message);
		self::assertStringContainsString('Contraseña de la cuenta de la aplicación', $message);
		self::assertStringContainsString('Escríbela otra vez', $message);
		self::assertStringNotContainsString($password, $message);
		// Se lee en otro proceso: el archivo es configuración, no código de la prueba.
		$read = proc_open(
			[PHP_BINARY, '-r', 'echo json_encode(require $argv[1]);', $output],
			[1 => ['pipe', 'w'], 2 => ['pipe', 'w']],
			$pipes,
		);
		$stored = json_decode((string) stream_get_contents($pipes[1]), true);
		fclose($pipes[1]);
		fclose($pipes[2]);
		proc_close($read);
		self::assertSame($password, $stored['DB_PASSWORD'] ?? null);
		self::assertStringStartsWith("<?php\n", (string) file_get_contents($output));
		self::assertSame('0600', substr(sprintf('%o', fileperms($output)), -4));
	}

	public function testConfigureWritesNothingWhenThePasswordsDifferOrMySqlRefusesIt(): void
	{
		$password = $this->fixture->values['DB_PASSWORD'];
		$output = $this->temporary('config.php');
		// Distintas: no prueba nada ni escribe nada.
		[$status, $message] = $this->configure($this->arguments($output), [$password, $password . 'x']);
		self::assertSame(1, $status);
		self::assertStringContainsString(
			'Las dos contraseñas no coinciden. No se escribió la configuración.',
			$message,
		);
		self::assertFileDoesNotExist($output);
		// Vacía: tampoco.
		[$status, $message] = $this->configure($this->arguments($output), ['', '']);
		self::assertSame(1, $status);
		self::assertStringContainsString('La contraseña de la cuenta de la aplicación está vacía.', $message);
		self::assertFileDoesNotExist($output);
		// Iguales, pero MySQL la rechaza: el mensaje exacto, sin el DSN, la cuenta ni la contraseña.
		$wrong = 'Clave-equivocada-' . bin2hex(random_bytes(4));
		[$status, $message] = $this->configure($this->arguments($output), [$wrong, $wrong]);
		self::assertSame(1, $status);
		// La pregunta nombra la cuenta, para no confundirla con la de migración; el error no la muestra.
		self::assertStringContainsString('(' . $this->fixture->values['DB_USER'] . ')', $message);
		$error = substr($message, (int) strrpos($message, 'Escríbela otra vez: '));
		self::assertSame(
			'No se pudo entrar a MySQL con la cuenta de la aplicación. Revisa la contraseña.',
			trim(substr($error, strlen('Escríbela otra vez: '))),
		);
		$this->assertNothingLeaks($error, [$wrong]);
		self::assertStringNotContainsString($wrong, $message);
		self::assertFileDoesNotExist($output);
		// MySQL no responde en ese DSN: lo dice, sin mostrarlo, y tampoco escribe.
		$unreachable = 'mysql:unix_socket=/nonexistent/adelpos-license-test.sock;dbname=adelpos_license';
		[$status, $message] = $this->configure($this->arguments($output, $unreachable), [$password, $password]);
		self::assertSame(1, $status);
		self::assertStringContainsString(
			'No se pudo conectar con MySQL. Revisa que el servicio esté activo y el DSN.',
			$message,
		);
		self::assertStringNotContainsString('adelpos-license-test.sock', $message);
		self::assertFileDoesNotExist($output);
	}

	public function testConfigureAcceptsAnAccountThatDoesNotHaveItsPermissionsYet(): void
	{
		// En una instalación nueva, la cuenta de la aplicación recibe sus permisos después (bin/grants.php): la
		// prueba de conexión no elige la base, así que no confunde esa falta de permisos con una contraseña mala.
		$account = 'adelpos_license_test_' . bin2hex(random_bytes(5));
		$secret = 'Sin-Permisos-' . bin2hex(random_bytes(6));
		$this->fixture->owner->execute(
			"CREATE USER '" . $account . "'@'localhost' IDENTIFIED BY " . $this->fixture->owner->pdo->quote($secret),
		);
		try {
			$output = $this->temporary('config.php');
			$arguments = $this->arguments($output);
			$arguments[4] = '--user=' . $account;
			[$status, $message] = $this->configure($arguments, [$secret, $secret]);
			self::assertSame(0, $status, $message);
			self::assertFileExists($output);
			// La misma cuenta con otra contraseña sí se rechaza.
			unlink($output);
			[$status, $message] = $this->configure($arguments, [$secret . 'x', $secret . 'x']);
			self::assertSame(1, $status);
			self::assertStringContainsString('Revisa la contraseña.', $message);
			self::assertFileDoesNotExist($output);
		} finally {
			$this->fixture->owner->execute("DROP USER IF EXISTS '" . $account . "'@'localhost'");
		}
	}

	public function testATypedPasswordRefusedByMySqlIsNotBlamedOnTheConfiguration(): void
	{
		// migrate.php --user pide la contraseña de esa cuenta: si MySQL la rechaza, no es DB_PASSWORD.
		$config = $this->temporary('runtime.php');
		file_put_contents($config, "<?php\nreturn " . var_export($this->fixture->values, true) . ";\n");
		$process = proc_open(
			[PHP_BINARY, dirname(__DIR__, 2) . '/bin/migrate.php', '--user=' . $this->fixture->values['DB_USER']],
			[0 => ['pty'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']],
			$pipes,
			dirname(__DIR__, 2),
			['ADELPOS_LICENSE_CONFIG' => $config, 'PATH' => getenv('PATH') ?: '/usr/bin:/bin'],
		);
		usleep(400000);
		$typed = 'Escrita-Mal-' . bin2hex(random_bytes(4));
		fwrite($pipes[0], $typed . "\n");
		$message = stream_get_contents($pipes[1]) . stream_get_contents($pipes[2]);
		fclose($pipes[0]);
		fclose($pipes[1]);
		fclose($pipes[2]);
		self::assertSame(1, proc_close($process));
		self::assertStringContainsString(
			'MySQL rechazó la contraseña que escribiste para la cuenta de --user. Vuelve a ejecutar el comando.',
			$message,
		);
		self::assertStringNotContainsString('DB_PASSWORD', $message);
		self::assertStringNotContainsString($typed, $message);
	}

	public function testSkipConnectionTestIsOnlyForAutomatedTests(): void
	{
		$output = $this->temporary('config.php');
		$unreachable = 'mysql:unix_socket=/nonexistent/adelpos-license-test.sock;dbname=adelpos_license';
		[$status, $message] = $this->configure(
			[...$this->arguments($output, $unreachable), '--skip-connection-test'],
			['sin-probar', 'sin-probar'],
		);
		self::assertSame(0, $status, $message);
		self::assertFileExists($output);
		// La ayuda la documenta como opción solo de las pruebas automatizadas.
		[, $usage] = $this->configure(['--env=production'], []);
		self::assertStringContainsString('--skip-connection-test omite esa prueba: es solo para las pruebas', $usage);
	}

	public function testCommandsExplainARefusedPasswordAndAnImpossibleConnectionWithoutSecrets(): void
	{
		$values = $this->fixture->values;
		$refused = 'Rechazada-' . bin2hex(random_bytes(6));
		$cases = [
			'contraseña rechazada' => [
				['DB_PASSWORD' => $refused],
				'MySQL rechazó la contraseña de la cuenta configurada. Revisa DB_PASSWORD en la configuración.',
			],
			'sin conexión' => [
				[
					'DB_DSN' =>
						'mysql:unix_socket=/nonexistent/adelpos-license-test.sock;dbname=' . $this->fixture->database,
				],
				'No se pudo conectar con MySQL. Revisa que el servicio esté activo y el DSN.',
			],
		];
		foreach ($cases as $case => [$changes, $expected]) {
			$config = $this->temporary('runtime.php');
			$broken = array_replace($values, $changes);
			file_put_contents($config, "<?php\nreturn " . var_export($broken, true) . ";\n");
			foreach (['preflight.php', 'migrate.php'] as $command) {
				$process = proc_open(
					[PHP_BINARY, dirname(__DIR__, 2) . '/bin/' . $command],
					[0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']],
					$pipes,
					dirname(__DIR__, 2),
					['ADELPOS_LICENSE_CONFIG' => $config, 'PATH' => getenv('PATH') ?: '/usr/bin:/bin'],
				);
				fclose($pipes[0]);
				$message = stream_get_contents($pipes[1]) . stream_get_contents($pipes[2]);
				fclose($pipes[1]);
				fclose($pipes[2]);
				self::assertSame(1, proc_close($process), $case . ' · ' . $command);
				self::assertSame($expected, trim($message), $case . ' · ' . $command);
				$this->assertNothingLeaks($message, [$broken['DB_PASSWORD'], $broken['DB_DSN']]);
			}
		}
	}

	/** Ni el DSN, ni la cuenta, ni la contraseña, ni el mensaje original de MySQL aparecen. */
	private function assertNothingLeaks(string $message, array $secrets): void
	{
		foreach (
			[...$secrets, $this->fixture->values['DB_USER'], $this->fixture->database, 'SQLSTATE', 'mysql:']
			as $text
		) {
			self::assertStringNotContainsString($text, $message);
		}
		self::assertStringNotContainsString('Access denied', $message);
		self::assertStringNotContainsString('PDOException', $message);
	}
}
