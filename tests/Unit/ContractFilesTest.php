<?php
declare(strict_types=1);
namespace AdelPos\License\Tests\Unit;

use AdelPos\License\Domain\{
	ActivationCode,
	ApiProblem,
	CalendarPeriod,
	Credit,
	Jws,
	LicenseContent,
	LicenseTerms,
	Money,
	OfflineRequest,
	Protocol,
};
use AdelPos\License\Http\ApiKernel;
use AdelPos\License\Infrastructure\SigningKeys;
use AdelPos\License\Tests\ContractSchemas;
use PHPUnit\Framework\TestCase;

/**
 * Los archivos formales del contrato (contracts/v1/) y el código del servidor dicen lo mismo:
 * el esquema de la licencia, el OpenAPI, los archivos de prueba y el verificador de referencia.
 */
final class ContractFilesTest extends TestCase
{
	private static function root(): string
	{
		return dirname(__DIR__, 2);
	}

	/** Contenido de una licencia como lo arma el servidor: «features» es un objeto. */
	private static function content(string $json): array
	{
		$content = json_decode($json, true, 512, JSON_THROW_ON_ERROR);
		foreach (['features', 'feature_terms'] as $field) {
			if (is_array($content[$field] ?? null)) {
				$content[$field] = (object) $content[$field];
			}
		}
		return $content;
	}

	/**
	 * El mismo contenido como lo firmaría hoy el servidor: una licencia 1.0 pasa a «1.1», con «feature_terms» vacío
	 * si no lo tiene. Sirve para comparar las demás reglas del validador con las de los casos de la 1.0.
	 */
	private static function asSignedToday(array $content): array
	{
		if (($content['schema_version'] ?? null) !== '1.0') {
			return $content;
		}
		$content['schema_version'] = LicenseContent::SCHEMA_VERSION;
		if (!array_key_exists('feature_terms', $content)) {
			$content['feature_terms'] = new \stdClass();
		}
		return $content;
	}

	private static function contentOf(string $jws): string
	{
		return sodium_base642bin(explode('.', $jws)[1], SODIUM_BASE64_VARIANT_URLSAFE_NO_PADDING);
	}

	private static function accepts(array $content): bool
	{
		try {
			LicenseContent::assertValid($content);
			return true;
		} catch (\UnexpectedValueException) {
			return false;
		}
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

	public function testFixturesAreExactlyWhatTheirGeneratorWrites(): void
	{
		[$status, $output] = self::command([PHP_BINARY, 'contracts/v1/generate-fixtures.php', '--check']);
		self::assertSame(0, $status, $output);
		self::assertStringStartsWith('Comprobado: 20 licencias, 17 casos negativos, 10 casos de revisión', $output);
		// Los casos de la V1.1 se agregan sin cambiar los de la 1.0.
		self::assertStringContainsString(
			'Comprobado, de la V1.1: 8 licencias con funciones, 10 licencias que solo evalúa el cliente, ' .
				'6 casos negativos de funciones, 39 evaluaciones de funciones, 18 licencias para el verificador ' .
				'v1.0.0, 1 desbloqueo válido, 23 casos de desbloqueo, 1 caso de reintento y 25 cobros de ADEL POS Cloud.',
			$output,
		);
		// La carpeta del contrato solo tiene lo que la especificación enumera.
		$files = array_map('basename', glob(ContractSchemas::directory() . '/*'));
		sort($files);
		self::assertSame(
			[
				'README.md',
				'fixtures',
				'generate-fixtures.php',
				'license.schema.json',
				'openapi.yaml',
				'unlock.schema.json',
				'verify',
			],
			$files,
		);
		$fixtures = array_map('basename', glob(ContractSchemas::directory() . '/fixtures/*'));
		self::assertSame(['licenses', 'requests', 'unlocks', 'vectors.json'], $fixtures);
		self::assertSame('1.1', ContractSchemas::vectors()['fixture_version']);
	}

	public function testEveryFixtureKeyIsRejectedByTheServerInProduction(): void
	{
		$vectors = ContractSchemas::vectors();
		$names = array_column([...$vectors['signing_keys'], ...$vectors['installations']], 'name');
		sort($names);
		$known = SigningKeys::FIXTURE_SEEDS;
		sort($known);
		self::assertSame($known, $names);
		foreach ([...$vectors['signing_keys'], ...$vectors['installations']] as $key) {
			$name = $key['name'];
			// La semilla es pública y sale del nombre: es lo que el servidor reconoce y rechaza.
			self::assertSame(hash('sha256', 'ADELPOS LICENSE PUBLIC TEST ONLY V1 ' . $name), $key['seed_hex']);
		}
		self::assertSame(['test', 'test', 'production'], array_column($vectors['signing_keys'], 'environment'));
		// El nombre de una llave de firma es su «kid».
		self::assertSame(array_column($vectors['signing_keys'], 'kid'), array_column($vectors['signing_keys'], 'name'));
	}

	public function testValidLicensesComplyWithTheSchemaTheValidatorAndThePublisher(): void
	{
		$vectors = ContractSchemas::vectors();
		$keys = array_column($vectors['signing_keys'], null, 'kid');
		self::assertSame(
			[
				'perpetual-0-months',
				'perpetual-6-months',
				'perpetual-12-months',
				'subscription-monthly',
				'subscription-annual',
				'trial-15-days',
				'custom',
				'closing-deactivated',
				'closing-transferred',
				'closing-revoked',
				'renewed-subscription',
				'trial-converted-to-subscription',
				'trial-converted-to-perpetual',
				'perpetual-with-maintenance',
				'plan-upgrade',
				'scheduled-reduction-applied',
				'self-service-transfer-before',
				'self-service-transfer-closing',
				'self-service-transfer-new',
				'rotated-key',
			],
			array_column($vectors['licenses'], 'name'),
		);
		$installations = array_column($vectors['installations'], 'server_id', 'name');
		// Las licencias 1.0 (las de la etapa 5) siguen cumpliendo el esquema y su firma; el servidor ya no las firma:
		// desde el contrato V1.1 firma «1.1» con «feature_terms». Las 1.1 que firma son las de «feature_licenses».
		$fields10 = array_values(array_diff(LicenseContent::FIELDS, ['feature_terms']));
		foreach ([...$vectors['licenses'], ...$vectors['feature_licenses']] as $license) {
			$name = $license['name'];
			$current = $license['content']['schema_version'] === LicenseContent::SCHEMA_VERSION;
			// 0. Va a la instalación que la verifica.
			self::assertSame($installations[$license['installation']], $license['content']['server_id'], $name);
			// 1. Cumple el esquema publicado.
			self::assertNull(ContractSchemas::licenseErrors($license['content_json']), $name);
			// 2. Sus campos van en el orden del contrato. El validador del servidor acepta las 1.1 y rechaza las 1.0.
			$content = self::content($license['content_json']);
			self::assertSame($current ? LicenseContent::FIELDS : $fields10, array_keys($content), $name);
			// El servidor solo firma «cloud», con su condición: ni los módulos del producto sintético de las licencias
			// 1.0 ni la función desconocida de «unknown-feature», que existe para comprobar que el cliente la ignora.
			$unknown = array_diff(array_keys(get_object_vars($content['features'])), LicenseContent::FEATURES);
			self::assertSame($current && $unknown === [], self::accepts($content), $name);
			self::assertSame($unknown === [], self::accepts(self::asSignedToday($content)), $name);
			self::assertSame($keys[$license['kid']]['environment'], $content['environment'], $name);
			// 3. El servidor, con esa llave, firma exactamente los mismos bytes.
			$pair = sodium_crypto_sign_seed_keypair(hex2bin($keys[$license['kid']]['seed_hex']));
			self::assertSame(
				$license['jws'],
				Jws::sign($content, $license['kid'], sodium_crypto_sign_secretkey($pair)),
				$name,
			);
			self::assertSame(
				'{"alg":"EdDSA","kid":"' . $license['kid'] . '","typ":"adelpos-lic+jws"}',
				$license['header_json'],
			);
			self::assertSame($license['content_json'], self::contentOf($license['jws']), $name);
			self::assertSame(hash('sha256', $license['jws']), $license['sha256'], $name);
			// 4. El archivo .lic es ese mismo JWS, sin nada más.
			self::assertSame(
				$license['jws'],
				file_get_contents(ContractSchemas::directory() . '/fixtures/licenses/' . $name . '.lic'),
				$name,
			);
		}
		// Los tres motivos de cierre están representados; «transferred», por el propietario y por autoservicio.
		$reasons = array_filter(array_map(fn(array $l) => $l['content']['status_reason'], $vectors['licenses']));
		sort($reasons);
		self::assertSame(['deactivated', 'revoked', 'transferred', 'transferred'], array_values($reasons));
	}

	public function testTheSelfServiceTransferKeepsTheDatesAndTheRightsOfTheLicense(): void
	{
		$vectors = ContractSchemas::vectors();
		$licenses = array_column($vectors['licenses'], null, 'name');
		$before = $licenses['self-service-transfer-before']['content'];
		$closing = $licenses['self-service-transfer-closing']['content'];
		$new = $licenses['self-service-transfer-new']['content'];
		// Las fechas, el plan, los cupos, los módulos y el titular no cambian al transferir (decisión 5 del propietario).
		$kept = array_flip([
			'license_id',
			'licensee_name',
			'license_type',
			'billing_period',
			'period_starts_at',
			'expires_at',
			'grace_days',
			'updates_until',
			'plan',
			'limits',
			'features',
		]);
		self::assertSame(array_intersect_key($before, $kept), array_intersect_key($closing, $kept));
		self::assertSame(array_intersect_key($before, $kept), array_intersect_key($new, $kept));
		// La anterior conserva su activación y recibe su cierre; la nueva es otra activación en otra instalación.
		self::assertSame(
			[$before['activation_id'], $before['server_id'], 'revoked', 'transferred', 2],
			[
				$closing['activation_id'],
				$closing['server_id'],
				$closing['license_status'],
				$closing['status_reason'],
				$closing['license_revision'],
			],
		);
		self::assertNotSame($before['activation_id'], $new['activation_id']);
		self::assertNotSame($before['server_id'], $new['server_id']);
		self::assertSame(
			['active', null, 3],
			[$new['license_status'], $new['status_reason'], $new['license_revision']],
		);
		// Las dos revisiones son de la misma transacción.
		self::assertSame($closing['issued_at'], $new['issued_at']);
		$cases = array_column($vectors['revision_cases'], null, 'name');
		self::assertSame(
			[
				['installation-fixture-b', 'accepted'],
				['installation-fixture-a', 'accepted'],
				['installation-fixture-a', 'other_installation'],
			],
			[
				[
					$cases['transfer-new-installation-first-revision']['installation'],
					$cases['transfer-new-installation-first-revision']['expected'],
				],
				[
					$cases['transfer-old-installation-closing']['installation'],
					$cases['transfer-old-installation-closing']['expected'],
				],
				[
					$cases['transfer-new-revision-is-not-for-the-old-installation']['installation'],
					$cases['transfer-new-revision-is-not-for-the-old-installation']['expected'],
				],
			],
		);
		self::assertCount(10, $vectors['revision_cases']);
	}

	public function testNegativeLicensesFailTheSchemaAndTheValidatorExactlyWhenExpected(): void
	{
		$cases = ContractSchemas::vectors()['negative_licenses'];
		// Los casos que pide la sección 13 del contrato.
		foreach (
			[
				'altered-signature',
				'unknown-kid',
				'test-license-on-production-installation',
				'test-key-under-production-kid',
				'environment-does-not-match-kid',
				'other-installation',
				'other-product',
				'missing-field',
				'schema-version-2',
				'wrong-types',
			]
			as $required
		) {
			self::assertContains($required, array_column($cases, 'name'));
		}
		foreach ($cases as $case) {
			$json = self::contentOf($case['jws']);
			$schemaValid = ContractSchemas::licenseErrors($json) === null;
			self::assertSame($case['schema_valid'], $schemaValid, $case['name']);
			// El validador del servidor coincide con el esquema en todos estos casos (con el contenido como lo
			// firmaría hoy: los casos son de la 1.0).
			self::assertSame($schemaValid, self::accepts(self::asSignedToday(self::content($json))), $case['name']);
		}
	}

	public function testEveryRuleOfTheServerValidatorIsInTheSchemaExceptTheOnesASchemaCannotExpress(): void
	{
		$inSchema = 0;
		$codeOnly = [];
		foreach (LicenseContentTest::invalidCases() as $index => $case) {
			[$base, $changes, $field] = $case;
			$content = LicenseContentTest::applyCase($base, $changes);
			$rejected = ContractSchemas::licenseErrors(Protocol::json($content)) !== null;
			if ($case[3] ?? true) {
				self::assertTrue($rejected, 'El esquema acepta el caso ' . $index . ' (' . $field . ')');
				$inSchema++;
			} else {
				// Reglas que solo comprueba el servidor: el esquema las deja pasar.
				self::assertFalse($rejected, 'El esquema ya rechaza el caso ' . $index . ' (' . $field . ')');
				$codeOnly[] = $field;
			}
		}
		self::assertSame(75, $inSchema);
		// Fechas cruzadas, calendario real, seis decimales exactos, orden de las claves y la
		// diferencia entre 7 y 7.0 o entre lista y objeto, que en JSON no existe. Desde la V1.1, además: que el
		// servidor firma «1.1» y solo «cloud», que las claves de «features» y «feature_terms» coinciden, y las
		// condiciones de ADEL POS Cloud que dependen del tipo de licencia (§11.5). Desde la revisión editorial
		// (etapa 7), que el servidor solo firma «source» «plan» o «addon»: el esquema admite cualquier texto no
		// vacío, como el cliente (§4.1).
		sort($codeOnly);
		self::assertSame(
			[
				'expires_at',
				'expires_at',
				'feature_terms',
				'feature_terms',
				'feature_terms.cloud',
				'feature_terms.cloud.grace_days',
				'feature_terms.cloud.grace_days',
				'feature_terms.cloud.grace_days',
				'feature_terms.cloud.source',
				'feature_terms.cloud.source',
				'feature_terms.cloud.source',
				'feature_terms.cloud.until',
				'feature_terms.cloud.until',
				'feature_terms.cloud.until',
				'features',
				'features',
				'issued_at',
				'issued_at',
				'license_revision',
				'limits',
				'plan',
				'schema_version',
				'updates_until',
				'updates_until',
				'updates_until',
			],
			$codeOnly,
		);
	}

	public function testDateCasesAreReproducedByTheDateEngine(): void
	{
		$dates = ContractSchemas::vectors()['dates'];
		self::assertCount(12, $dates['add_months']);
		foreach ($dates['add_months'] as $case) {
			$start = new \DateTimeImmutable($case['start']);
			$anchor = CalendarPeriod::anchor($start, $case['time_zone']);
			$result = CalendarPeriod::addMonths(
				$start,
				$case['months'],
				$case['time_zone'],
				$anchor['day'],
				$anchor['time'],
			);
			self::assertSame($case['expected'], CalendarPeriod::utc($result), $case['name']);
		}
		self::assertCount(2, $dates['add_days']);
		foreach ($dates['add_days'] as $case) {
			$result = CalendarPeriod::addDays(
				new \DateTimeImmutable($case['start']),
				$case['days'],
				$case['time_zone'],
			);
			self::assertSame($case['expected'], CalendarPeriod::utc($result), $case['name']);
		}
		self::assertCount(10, $dates['first_period']);
		foreach ($dates['first_period'] as $case) {
			$period = CalendarPeriod::firstPeriod(
				$case['terms'],
				new \DateTimeImmutable($case['start']),
				$case['time_zone'],
			);
			self::assertSame(
				$case['expected'],
				[
					'period_starts_at' => CalendarPeriod::utc($period['period_starts_at']),
					'expires_at' => $period['expires_at'] === null ? null : CalendarPeriod::utc($period['expires_at']),
					'updates_until' => CalendarPeriod::utc($period['updates_until']),
					'anchor_day' => $period['anchor_day'],
					'anchor_local_time' => $period['anchor_local_time'],
				],
				$case['name'],
			);
		}
	}

	/** Casos del ciclo comercial (etapa 3): renovación, conversión de una prueba y mantenimiento. */
	public function testCommercialDateCasesAreReproducedByTheDateEngine(): void
	{
		$dates = ContractSchemas::vectors()['dates'];
		$utc = fn(?\DateTimeImmutable $instant): ?string => $instant === null ? null : CalendarPeriod::utc($instant);
		self::assertCount(9, $dates['renewal']);
		foreach ($dates['renewal'] as $case) {
			$renewal = CalendarPeriod::renewal(
				new \DateTimeImmutable($case['expires_at']),
				$case['grace_days'],
				new \DateTimeImmutable($case['paid_at']),
				LicenseTerms::BILLING_MONTHS[$case['billing_period']],
				$case['time_zone'],
				$case['anchor_day'],
				$case['anchor_local_time'],
			);
			self::assertSame(
				$case['expected'],
				[
					'period_starts_at' => $utc($renewal['period_starts_at']),
					'expires_at' => $utc($renewal['expires_at']),
					'anchor_day' => $renewal['anchor_day'],
					'anchor_local_time' => $renewal['anchor_local_time'],
				],
				$case['name'],
			);
		}
		self::assertCount(4, $dates['conversion']);
		foreach ($dates['conversion'] as $case) {
			$period = CalendarPeriod::firstPeriod(
				$case['terms'],
				new \DateTimeImmutable($case['paid_at']),
				$case['time_zone'],
			);
			self::assertSame(
				$case['expected'],
				[
					'period_starts_at' => $utc($period['period_starts_at']),
					'expires_at' => $utc($period['expires_at']),
					'updates_until' => $utc($period['updates_until']),
					'anchor_day' => $period['anchor_day'],
					'anchor_local_time' => $period['anchor_local_time'],
				],
				$case['name'],
			);
		}
		self::assertCount(3, $dates['maintenance']);
		foreach ($dates['maintenance'] as $case) {
			$maintenance = CalendarPeriod::maintenance(
				new \DateTimeImmutable($case['updates_until']),
				new \DateTimeImmutable($case['paid_at']),
				$case['time_zone'],
				$case['anchor_day'],
				$case['anchor_local_time'],
			);
			self::assertSame(
				$case['expected'],
				[
					'updates_from' => $utc($maintenance['updates_from']),
					'updates_until' => $utc($maintenance['updates_until']),
					'anchor_day' => $maintenance['anchor_day'],
					'anchor_local_time' => $maintenance['anchor_local_time'],
				],
				$case['name'],
			);
		}
	}

	public function testCreditCasesAreReproducedToTheCent(): void
	{
		$credits = ContractSchemas::vectors()['credits'];
		self::assertCount(11, $credits);
		foreach ($credits as $case) {
			$periods = [];
			foreach ($case['periods'] as $period) {
				// El valor del periodo es lo cobrado más la bonificación aplicada en ese pago (aclaración n.º 28).
				self::assertSame($period['amount_cents'] + $period['applied_credit_cents'], $period['value_cents']);
				foreach (['amount', 'applied_credit', 'value'] as $field) {
					self::assertSame(Money::toSql($period[$field . '_cents']), $period[$field . '_mxn'], $case['name']);
				}
				$periods[] = [
					'value' => $period['value_cents'],
					'starts_at' => new \DateTimeImmutable($period['period_starts_at']),
					'ends_at' => new \DateTimeImmutable($period['expires_at']),
				];
			}
			$result = Credit::total($periods, new \DateTimeImmutable($case['paid_at']));
			$parts = [];
			foreach ($result['parts'] as $part) {
				$parts[] = [
					'remaining_seconds' => $part['remaining_seconds'],
					'period_seconds' => $part['period_seconds'],
					'credit_cents' => $part['credit'],
					'credit_mxn' => Money::toSql($part['credit']),
				];
			}
			self::assertSame(
				$case['expected'],
				[
					'parts' => $parts,
					'credit_cents' => $result['credit'],
					'credit_mxn' => Money::toSql($result['credit']),
				],
				$case['name'],
			);
		}
	}

	public function testProofsAndOfflineRequestsAreReproducedByTheProtocol(): void
	{
		$vectors = ContractSchemas::vectors();
		$installations = array_column($vectors['installations'], null, 'name');
		// Las cuatro acciones del desafío, «transfer» incluida (etapa 4).
		self::assertSame(['activate', 'transfer', 'refresh', 'deactivate'], array_column($vectors['proofs'], 'action'));
		foreach ($vectors['proofs'] as $proof) {
			self::assertSame(
				$proof['message'],
				Protocol::proofMessage($proof['action'], $proof, $proof['nonce']),
				$proof['action'],
			);
			self::assertTrue(
				sodium_crypto_sign_verify_detached(
					Protocol::decode($proof['proof'], 64),
					$proof['message'],
					Protocol::decode($installations[$proof['installation']]['public_key'], 32),
				),
				$proof['action'],
			);
		}
		self::assertSame(['activate', 'renew', 'deactivate'], array_column($vectors['offline_requests'], 'action'));
		foreach ($vectors['offline_requests'] as $request) {
			$verified = OfflineRequest::verify($request['envelope_json']);
			// El servidor conserva el contenido sin el código comercial.
			self::assertSame(array_diff_key($request['payload'], ['license_key' => true]), $verified['payload']);
			self::assertSame(
				$installations[$request['installation']]['public_key'],
				Protocol::encode($verified['public']),
			);
			self::assertSame(
				OfflineRequest::SIGNATURE_PREFIX . Protocol::encode($request['payload_json']),
				$request['message'],
			);
			self::assertSame(
				$request['envelope_json'],
				file_get_contents(
					ContractSchemas::directory() . '/fixtures/requests/' . $request['action'] . '.licreq',
				),
			);
		}
	}

	/** Firma Ed25519 de un JWS con la llave pública de su «kid». */
	private static function signedBy(string $jws, string $kid): bool
	{
		$keys = array_column(ContractSchemas::vectors()['signing_keys'], 'public_key', 'kid');
		[$header, $content, $signature] = explode('.', $jws);
		return sodium_crypto_sign_verify_detached(
			sodium_base642bin($signature, SODIUM_BASE64_VARIANT_URLSAFE_NO_PADDING),
			$header . '.' . $content,
			sodium_base642bin($keys[$kid], SODIUM_BASE64_VARIANT_URLSAFE_NO_PADDING),
		);
	}

	/** Contrato V1.1: las licencias con funciones que el servidor puede firmar (secciones 4 y 4.1). */
	public function testFeatureLicensesFollowTheSchemaTheFieldOrderAndTheirFiles(): void
	{
		$vectors = ContractSchemas::vectors();
		self::assertSame(
			[
				'cloud-by-plan',
				'cloud-addon-subscription',
				'cloud-addon-perpetual',
				'without-features',
				'cloud-in-grace',
				'cloud-expired',
				'unknown-feature',
				'cloud-closing-deactivated',
			],
			array_column($vectors['feature_licenses'], 'name'),
		);
		$installations = array_column($vectors['installations'], 'server_id', 'name');
		// Los 21 campos de la 1.0, en su orden, y al final «feature_terms».
		$schema = json_decode(
			file_get_contents(ContractSchemas::directory() . '/license.schema.json'),
			true,
			512,
			JSON_THROW_ON_ERROR,
		);
		$fields = [...$schema['required'], 'feature_terms'];
		self::assertCount(22, $fields);
		$sources = [];
		foreach ($vectors['feature_licenses'] as $license) {
			$name = $license['name'];
			$content = $license['content'];
			self::assertSame($installations[$license['installation']], $content['server_id'], $name);
			self::assertSame('1.1', $content['schema_version'], $name);
			self::assertSame($fields, array_keys($content), $name);
			self::assertNull(ContractSchemas::licenseErrors($license['content_json']), $name);
			// Las dos listas tienen las mismas claves, y cada condición, sus tres campos en orden y con seis
			// decimales, como firma el servidor.
			self::assertSame(array_keys($content['features']), array_keys($content['feature_terms']), $name);
			foreach ($content['feature_terms'] as $feature => $term) {
				self::assertSame(['source', 'until', 'grace_days'], array_keys($term), $name);
				self::assertMatchesRegularExpression('/\.\d{6}Z\z/', $term['until'], $name);
				$sources[] = $content['license_type'] . ' ' . $feature . ' ' . $term['source'];
			}
			// Encabezado, firma, contenido y archivo .lic, como en las licencias de la 1.0.
			self::assertSame(
				'{"alg":"EdDSA","kid":"' . $license['kid'] . '","typ":"adelpos-lic+jws"}',
				$license['header_json'],
			);
			self::assertTrue(self::signedBy($license['jws'], $license['kid']), $name);
			self::assertSame($license['content_json'], self::contentOf($license['jws']), $name);
			self::assertSame(hash('sha256', $license['jws']), $license['sha256'], $name);
			self::assertSame(
				$license['jws'],
				file_get_contents(ContractSchemas::directory() . '/fixtures/licenses/' . $name . '.lic'),
				$name,
			);
		}
		// «cloud» por plan, y por agregado en suscripción y en perpetua.
		foreach (['subscription cloud plan', 'subscription cloud addon', 'perpetual cloud addon'] as $source) {
			self::assertContains($source, $sources);
		}
		// Sin funciones: los dos objetos vacíos.
		self::assertStringEndsWith(
			'"features":{},"feature_terms":{}}',
			array_column($vectors['feature_licenses'], 'content_json', 'name')['without-features'],
		);
	}

	/**
	 * Contrato V1.1: lo que solo puede encontrar un cliente (el servidor nunca lo firma) y lo que se rechaza
	 * por completo. El esquema describe lo que firma el servidor, salvo «source», que admite cualquier texto no
	 * vacío como el cliente; coincide con «schema_valid».
	 */
	public function testFeatureEdgeAndNegativeLicensesMatchTheSchemaExactlyWhenExpected(): void
	{
		$vectors = ContractSchemas::vectors();
		self::assertSame(
			[
				'v1-0-cloud-without-terms',
				'v1-0-with-feature-terms',
				'cloud-beyond-license',
				'cloud-terms-without-feature',
				'cloud-feature-without-terms',
				'malformed-terms',
				'cloud-source-unknown',
				'cloud-source-empty',
				'cloud-terms-extra-field',
				'cloud-grace-out-of-range',
			],
			array_column($vectors['feature_edge_licenses'], 'name'),
		);
		foreach ($vectors['feature_edge_licenses'] as $license) {
			$name = $license['name'];
			self::assertSame(
				$license['schema_valid'],
				ContractSchemas::licenseErrors($license['content_json']) === null,
				$name,
			);
			self::assertSame($license['content_json'], self::contentOf($license['jws']), $name);
			self::assertSame(
				$license['jws'],
				file_get_contents(ContractSchemas::directory() . '/fixtures/licenses/' . $name . '.lic'),
				$name,
			);
		}
		// Un esquema no puede comparar las claves de «features» y de «feature_terms».
		$valid = array_column($vectors['feature_edge_licenses'], 'schema_valid', 'name');
		self::assertTrue($valid['cloud-terms-without-feature']);
		self::assertTrue($valid['cloud-feature-without-terms']);
		// Una «source» desconocida cumple el esquema; vacía, con un campo de más o con «grace_days» fuera de
		// rango, no (contrato §4.1, C1 y C2).
		self::assertTrue($valid['cloud-source-unknown']);
		self::assertFalse($valid['cloud-source-empty']);
		self::assertFalse($valid['cloud-terms-extra-field']);
		self::assertFalse($valid['cloud-grace-out-of-range']);

		$negative = $vectors['feature_negative_licenses'];
		self::assertSame(
			[
				'feature-value-false',
				'feature-value-text',
				'v1-1-without-feature-terms',
				'v1-2-without-feature-terms',
				'feature-terms-is-a-list',
				'feature-terms-is-null',
			],
			array_column($negative, 'name'),
		);
		foreach ($negative as $case) {
			self::assertSame('invalid_content', $case['expected_error'], $case['name']);
			$schemaValid = ContractSchemas::licenseErrors(self::contentOf($case['jws'])) === null;
			self::assertSame($case['schema_valid'], $schemaValid, $case['name']);
		}
	}

	/** Contrato V1.1: cada condición de la regla de «función activa» (sección 4.1) decide algún caso. */
	public function testFeatureCasesCoverEveryConditionOfTheRule(): void
	{
		$vectors = ContractSchemas::vectors();
		$licenses = array_column(
			[...$vectors['feature_licenses'], ...$vectors['feature_edge_licenses']],
			'content',
			'name',
		);
		$reasons = [];
		foreach ($vectors['feature_cases'] as $case) {
			self::assertArrayHasKey($case['license'], $licenses, $case['name']);
			self::assertMatchesRegularExpression('/\A\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}\.\d{6}Z\z/', $case['now']);
			// Solo «active» (antes de until) y «grace» (en su tolerancia) son una función activa.
			self::assertSame(
				in_array($case['expected_reason'], ['active', 'grace'], true),
				$case['expected_active'],
				$case['name'],
			);
			$reasons[] = $case['expected_reason'];
		}
		$reasons = array_values(array_unique($reasons));
		sort($reasons);
		self::assertSame(
			[
				'active',
				'expired',
				'grace',
				'license_expired',
				'license_revoked',
				'malformed_terms',
				'not_in_features',
				'without_terms',
			],
			$reasons,
		);
		// Una «source» que no es texto o que está vacía desactiva la función; un texto desconocido no (contrato
		// §4.1, C1 y C2).
		$malformed = array_filter($vectors['feature_cases'], fn(array $case) => $case['license'] === 'malformed-terms');
		$byFeature = array_column($malformed, 'expected_reason', 'feature');
		self::assertSame('malformed_terms', $byFeature['source_numero']);
		self::assertSame('malformed_terms', $byFeature['source_vacia']);
		self::assertSame('active', $byFeature['source_otro_texto']);
		// Lo mismo en la condición de «cloud» misma: la licencia se acepta y solo cambia si la función está activa.
		$cloudCases = [];
		foreach ($vectors['feature_cases'] as $case) {
			if (str_starts_with($case['license'], 'cloud-') && $case['feature'] === 'cloud') {
				$cloudCases[$case['license']] = $case['expected_reason'];
			}
		}
		self::assertSame('active', $cloudCases['cloud-source-unknown']);
		self::assertSame('malformed_terms', $cloudCases['cloud-source-empty']);
		self::assertSame('malformed_terms', $cloudCases['cloud-terms-extra-field']);
		self::assertSame('malformed_terms', $cloudCases['cloud-grace-out-of-range']);
		foreach (array_keys($cloudCases) as $name) {
			if (
				str_starts_with($name, 'cloud-source-') ||
				in_array($name, ['cloud-terms-extra-field', 'cloud-grace-out-of-range'], true)
			) {
				self::assertContains($name, $vectors['legacy_compatibility']['accepted_licenses'], $name);
			}
		}
		// Cada clave de esa licencia se evalúa, y su «cloud» sana sigue activa.
		self::assertSame(array_keys($licenses['malformed-terms']['features']), array_keys($byFeature));
		self::assertSame('active', $byFeature['cloud']);
	}

	/** Contrato V1.1: el desbloqueo de hora (sección 9.3), su esquema, su archivo y sus casos. */
	public function testUnlocksFollowTheirSchemaAndTheirFiles(): void
	{
		$vectors = ContractSchemas::vectors();
		$licenses = array_column($vectors['feature_licenses'], 'content', 'name');
		$installations = array_column($vectors['installations'], null, 'name');
		self::assertSame(['valid'], array_column($vectors['unlocks'], 'name'));
		foreach ($vectors['unlocks'] as $unlock) {
			$content = $unlock['content'];
			self::assertNull(ContractSchemas::unlockErrors($unlock['content_json']));
			self::assertSame(
				[
					'schema_version',
					'product_id',
					'environment',
					'unlock_id',
					'license_id',
					'activation_id',
					'server_id',
					'installation_public_key',
					'issued_at',
					'expires_at',
				],
				array_keys($content),
			);
			self::assertSame(
				'{"alg":"EdDSA","kid":"' . $unlock['kid'] . '","typ":"adelpos-unlock+jws"}',
				$unlock['header_json'],
			);
			self::assertTrue(self::signedBy($unlock['jws'], $unlock['kid']));
			self::assertSame($unlock['content_json'], self::contentOf($unlock['jws']));
			self::assertSame(hash('sha256', $unlock['jws']), $unlock['sha256']);
			self::assertSame(
				$unlock['jws'],
				file_get_contents(ContractSchemas::directory() . '/fixtures/unlocks/' . $unlock['name'] . '.unlock'),
			);
			// Es para su licencia, su activación y su instalación, y vence 24 horas después de emitirse.
			$license = $licenses[$unlock['license']];
			self::assertSame(
				[$license['license_id'], $license['activation_id'], $license['server_id']],
				[$content['license_id'], $content['activation_id'], $content['server_id']],
			);
			self::assertSame(
				$installations[$unlock['installation']]['public_key'],
				$content['installation_public_key'],
			);
			self::assertSame(
				86400,
				(new \DateTimeImmutable($content['expires_at']))->getTimestamp() -
					(new \DateTimeImmutable($content['issued_at']))->getTimestamp(),
			);
		}
		$cases = $vectors['unlock_cases'];
		// Los casos que pide la sección 13 del contrato.
		foreach (
			[
				'valid',
				'altered-signature',
				'other-installation',
				'other-activation',
				'expired',
				'local-clock-before-issued-at-minus-10-minutes',
				'reused-unlock-id',
				'license-presented-as-unlock',
				'unlock-presented-as-license',
			]
			as $required
		) {
			self::assertContains($required, array_column($cases, 'name'));
		}
		foreach ($cases as $case) {
			// El contenido cumple el esquema de lo que dice ser exactamente cuando el caso lo dice.
			$json = self::contentOf($case['jws']);
			$errors =
				$case['presented_as'] === 'license'
					? ContractSchemas::licenseErrors($json)
					: ContractSchemas::unlockErrors($json);
			self::assertSame($case['schema_valid'], $errors === null, $case['name']);
			// Aceptado, la última hora confiable pasa a ser su «issued_at»; rechazado, no cambia.
			if ($case['presented_as'] === 'unlock') {
				self::assertSame(
					$case['expected'] === 'accepted'
						? json_decode($json, true)['issued_at']
						: $case['last_trusted_time'],
					$case['expected_last_trusted_time'],
					$case['name'],
				);
			}
		}
		// El «typ» cruzado se rechaza en los dos sentidos.
		$byName = array_column($cases, null, 'name');
		self::assertSame('invalid_header', $byName['license-presented-as-unlock']['expected']);
		self::assertSame(
			['license', 'invalid_header'],
			[
				$byName['unlock-presented-as-license']['presented_as'],
				$byName['unlock-presented-as-license']['expected'],
			],
		);
	}

	/** Contrato V1.1, sección 8.7: el mismo «request_id» con otro desafío responde 409 REQUEST_CONFLICT. */
	public function testRequestConflictIsDocumentedWithValidRequestsAndProofs(): void
	{
		$vectors = ContractSchemas::vectors();
		$installations = array_column($vectors['installations'], null, 'name');
		self::assertCount(1, $vectors['request_conflicts']);
		$case = $vectors['request_conflicts'][0];
		self::assertSame(['/v1/activations', 'activate'], [$case['path'], $case['action']]);
		$steps = $case['steps'];
		// Mismo «request_id» con otro desafío; un reintento idéntico; y un «request_id» nuevo para el desafío nuevo.
		self::assertSame($steps[0]['request']['request_id'], $steps[1]['request']['request_id']);
		self::assertNotSame($steps[0]['challenge']['challenge_id'], $steps[1]['challenge']['challenge_id']);
		self::assertSame($steps[0]['request'], $steps[2]['request']);
		self::assertSame($steps[1]['challenge'], $steps[3]['challenge']);
		self::assertNotSame($steps[1]['request']['request_id'], $steps[3]['request']['request_id']);
		self::assertSame([200, 409, 200, 200], array_column($steps, 'expected_status'));
		self::assertSame([null, null, 0, null], array_column($steps, 'expected_same_response_as_step'));
		$conflict = $steps[1]['expected_error'];
		self::assertSame(
			['REQUEST_CONFLICT', $steps[1]['request']['request_id']],
			[$conflict['code'], $conflict['request_id']],
		);
		// El error esperado cumple el formato del OpenAPI, con cualquier «message».
		$error = [
			'error' => [
				'code' => $conflict['code'],
				'message' => 'El identificador de la solicitud ya se usó con otro contenido.',
				'request_id' => $conflict['request_id'],
				'details' => new \stdClass(),
			],
		];
		self::assertNull(ContractSchemas::componentErrors('Error', json_encode($error, JSON_THROW_ON_ERROR)));
		$key = sodium_base642bin(
			$installations[$case['installation']]['public_key'],
			SODIUM_BASE64_VARIANT_URLSAFE_NO_PADDING,
		);
		foreach ($steps as $index => $step) {
			$request = $step['request'];
			// La respuesta del desafío, con su «server_time», y la petición cumplen el OpenAPI.
			self::assertNull(
				ContractSchemas::componentErrors(
					'ChallengeResponse',
					json_encode($step['challenge'], JSON_THROW_ON_ERROR),
				),
			);
			self::assertNull(ContractSchemas::requestErrors($case['path'], $step['request_json']), (string) $index);
			self::assertSame(json_decode($step['request_json'], true), $request);
			// Las cuatro pruebas de posesión son válidas (sección 8.2).
			$message = implode("\n", [
				'ADELPOS-LIC-V1',
				$case['action'],
				$step['challenge']['challenge_id'],
				$step['challenge']['nonce'],
				$request['product_id'],
				$request['server_id'],
				'-',
			]);
			self::assertSame($message, $step['proof_message'], (string) $index);
			self::assertSame($step['challenge']['challenge_id'], $request['challenge_id']);
			self::assertTrue(
				sodium_crypto_sign_verify_detached(
					sodium_base642bin($request['proof'], SODIUM_BASE64_VARIANT_URLSAFE_NO_PADDING),
					$message,
					$key,
				),
				(string) $index,
			);
		}
	}

	/**
	 * Contrato V1.1, sección 11.5: los cobros de ADEL POS Cloud tienen el formato acordado y sus resultados
	 * son coherentes con las reglas. Las fechas las comprueba la suite del servidor contra su motor.
	 */
	public function testCloudChargesHaveTheAgreedShapeAndConsistentResults(): void
	{
		$charges = ContractSchemas::vectors()['cloud_charges'];
		self::assertCount(25, $charges);
		$instant = '/\A\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}\.\d{6}Z\z/';
		$localTime = '/\A\d{2}:\d{2}:\d{2}\.\d{6}\z/';
		$periods = [];
		$kinds = [];
		foreach ($charges as $case) {
			$name = $case['name'];
			$license = $case['license'];
			$addon = $case['addon'];
			$expected = $case['expected'];
			self::assertSame(
				['name', 'description', 'time_zone', 'monthly_price', 'license', 'addon', 'paid_at', 'expected'],
				array_keys($case),
				$name,
			);
			self::assertSame(
				[
					'result',
					'reason',
					'kind',
					'prorated',
					'days_remaining',
					'days_period',
					'amount',
					'covers_from',
					'until',
					'anchor_day',
					'anchor_local_time',
				],
				array_keys($expected),
				$name,
			);
			self::assertContains($case['time_zone'], \DateTimeZone::listIdentifiers(), $name);
			foreach ([$case['paid_at'], $expected['covers_from'], $expected['until']] as $value) {
				self::assertMatchesRegularExpression($instant, $value, $name);
			}
			self::assertMatchesRegularExpression($localTime, $expected['anchor_local_time'], $name);
			if ($license['license_type'] === 'subscription') {
				self::assertSame(
					['license_type', 'expires_at', 'anchor_day', 'anchor_local_time'],
					array_keys($license),
				);
				self::assertMatchesRegularExpression($instant, $license['expires_at'], $name);
				// En suscripción, los cortes son los de la licencia, y el tope es su «expires_at» (igual se permite).
				self::assertSame(
					[$license['anchor_day'], $license['anchor_local_time']],
					[$expected['anchor_day'], $expected['anchor_local_time']],
					$name,
				);
				self::assertSame(
					new \DateTimeImmutable($expected['until']) > new \DateTimeImmutable($license['expires_at'])
						? 'refused'
						: 'charged',
					$expected['result'],
					$name,
				);
			} else {
				// En perpetua: siempre el mes completo y sin tope.
				self::assertSame(['license_type' => 'perpetual'], $license, $name);
				self::assertSame(['charged', false], [$expected['result'], $expected['prorated']], $name);
			}
			self::assertSame($expected['result'] === 'refused' ? 'exceeds_license_period' : null, $expected['reason']);
			if ($addon === null) {
				self::assertSame(['first', $case['paid_at']], [$expected['kind'], $expected['covers_from']], $name);
			} else {
				self::assertSame(['until', 'anchor_day', 'anchor_local_time'], array_keys($addon), $name);
				// Límite = until + 5 × 24 h, exclusivo. En tiempo, desde el until anterior; si no, desde el pago.
				$limit = (new \DateTimeImmutable($addon['until']))->modify('+120 hours');
				$inTime = new \DateTimeImmutable($case['paid_at']) < $limit;
				self::assertSame($inTime ? 'next' : 'late', $expected['kind'], $name);
				self::assertSame($inTime ? $addon['until'] : $case['paid_at'], $expected['covers_from'], $name);
			}
			// Proporcional solo en suscripción, en el primer pago o fuera de tolerancia.
			self::assertSame(
				$license['license_type'] === 'subscription' && $expected['kind'] !== 'next',
				$expected['prorated'],
				$name,
			);
			self::assertSame($expected['prorated'], $expected['days_remaining'] !== null, $name);
			self::assertSame($expected['prorated'], $expected['days_period'] !== null, $name);
			// Monto: precio × días_restantes ÷ días_periodo en centavos, con la mitad hacia arriba, o el precio.
			if ($case['monthly_price'] === null) {
				self::assertNull($expected['amount'], $name);
			} else {
				self::assertMatchesRegularExpression('/\A\d+\.\d{2}\z/', $case['monthly_price'], $name);
				$price = (int) str_replace('.', '', $case['monthly_price']);
				$cents = $price;
				if ($expected['prorated']) {
					$remaining = $expected['days_remaining'];
					$period = $expected['days_period'];
					self::assertTrue($period >= 28 && $period <= 31 && $remaining >= 1 && $remaining <= $period, $name);
					$cents = intdiv(2 * $price * $remaining + $period, 2 * $period);
				}
				self::assertSame(sprintf('%d.%02d', intdiv($cents, 100), $cents % 100), $expected['amount'], $name);
			}
			if ($expected['prorated'] && $expected['kind'] === 'first') {
				$periods[] = $expected['days_period'];
			}
			$kinds[] = $license['license_type'] . ' ' . $expected['kind'];
		}
		// Lo que pide la sección 13: meses de 28, 29, 30 y 31 días; pagos siguientes en tiempo y fuera de
		// tolerancia, en los dos tipos; el tope; y, además, cambios de horario y el día ancla 31.
		$periods = array_values(array_unique($periods));
		sort($periods);
		self::assertSame([28, 29, 30, 31], $periods);
		foreach (
			[
				'subscription first',
				'subscription next',
				'subscription late',
				'perpetual first',
				'perpetual next',
				'perpetual late',
			]
			as $kind
		) {
			self::assertContains($kind, $kinds);
		}
		$byName = array_column($charges, 'expected', 'name');
		self::assertSame(
			[31, 31],
			[
				$byName['pago el mismo día del corte, después de su hora']['days_remaining'],
				$byName['pago el mismo día del corte, después de su hora']['days_period'],
			],
		);
		self::assertSame(1, $byName['pago el día anterior al corte']['days_remaining']);
		self::assertContains('refused', array_column(array_column($charges, 'expected'), 'result'));
		self::assertContains('America/New_York', array_column($charges, 'time_zone'));
		self::assertContains(31, array_column(array_column($charges, 'expected'), 'anchor_day'));
	}

	public function testOpenApiRoutesAreExactlyTheRoutesOfTheApi(): void
	{
		$openapi = ContractSchemas::openapi();
		self::assertSame('3.1.0', $openapi['openapi']);
		self::assertSame(array_keys(ApiKernel::ROUTES), array_keys($openapi['paths']));
		foreach ($openapi['paths'] as $path => $methods) {
			// Todas las rutas son POST y nada más.
			self::assertSame(['post'], array_keys($methods), $path);
		}
	}

	public function testOpenApiRequestsHaveExactlyTheFieldsOfTheProtocol(): void
	{
		$openapi = ContractSchemas::openapi();
		foreach (ApiKernel::ROUTES as $path => $action) {
			$reference = $openapi['paths'][$path]['post']['requestBody']['content']['application/json']['schema'];
			$schema = $openapi['components']['schemas'][basename($reference['$ref'])];
			$fields = Protocol::REQUEST_FIELDS[$action];
			self::assertSame($fields, $schema['required'], $path);
			self::assertSame($fields, array_keys($schema['properties']), $path);
			self::assertFalse($schema['additionalProperties'], $path);
		}
		self::assertSame(
			Protocol::CHALLENGE_ACTIONS,
			$openapi['components']['schemas']['ChallengeRequest']['properties']['action']['enum'],
		);
	}

	public function testOpenApiErrorsAreTheCodesAndStatusesOfTheContract(): void
	{
		$openapi = ContractSchemas::openapi();
		$codes = $openapi['components']['schemas']['ErrorCode'];
		self::assertSame(array_keys(ApiProblem::STATUS), $codes['enum']);
		self::assertSame(ApiProblem::STATUS, $codes['x-http-status']);
		// Cada ruta enumera los HTTP con los que puede responder.
		$expected = [
			'/v1/activations/challenge' => [200, 400, 413, 415, 429, 503],
			'/v1/activations' => [200, 400, 401, 403, 404, 409, 413, 415, 429, 503],
			'/v1/activations/transfer' => [200, 400, 401, 403, 404, 409, 413, 415, 429, 503],
			'/v1/activations/refresh' => [200, 400, 401, 409, 413, 415, 429, 503],
			'/v1/activations/deactivate' => [200, 400, 401, 409, 413, 415, 429, 503],
		];
		foreach ($expected as $path => $statuses) {
			self::assertSame($statuses, array_keys($openapi['paths'][$path]['post']['responses']), $path);
		}
		// El formato de error que produce el servidor cumple el del OpenAPI, para todos los códigos.
		foreach (array_keys(ApiProblem::STATUS) as $code) {
			$details = $code === 'ACTIVATION_LIMIT' ? ['transfer_available' => false] : [];
			foreach ([null, '44444444-4444-4444-8444-444444444441'] as $requestId) {
				$body = \AdelPos\License\Domain\ApiResponse::error(new ApiProblem($code, null, $details), $requestId);
				self::assertNull(ContractSchemas::componentErrors('Error', $body->body), $code);
			}
		}
	}

	public function testOpenApiExamplesComplyWithTheirOwnSchemas(): void
	{
		$openapi = ContractSchemas::openapi();
		$checked = 0;
		$check = function (array $content, string $where) use (&$checked): void {
			$media = $content['application/json'];
			foreach ($media['examples'] ?? [] as $name => $example) {
				$json = json_encode($example['value'], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);
				// Un objeto vacío del YAML llega aquí como lista vacía: «details» siempre es objeto.
				$json = str_replace('"details":[]', '"details":{}', $json);
				$schema = basename($media['schema']['$ref']);
				self::assertNull(ContractSchemas::componentErrors($schema, $json), $where . ' · ' . $name);
				$checked++;
			}
		};
		foreach ($openapi['paths'] as $path => $methods) {
			$check($methods['post']['requestBody']['content'], $path . ' petición');
			foreach ($methods['post']['responses'] as $status => $response) {
				if (isset($response['content'])) {
					$check($response['content'], $path . ' ' . $status);
				}
			}
		}
		foreach ($openapi['components']['responses'] as $name => $response) {
			$check($response['content'], 'respuesta ' . $name);
		}
		self::assertSame(25, $checked);
		// Los contenidos firmados del OpenAPI son los esquemas publicados: la licencia, 1.0 y 1.1, y el
		// desbloqueo de hora.
		$vectors = ContractSchemas::vectors();
		self::assertSame('license.schema.json', $openapi['components']['schemas']['LicenseContent']['$ref']);
		self::assertNull(ContractSchemas::componentErrors('LicenseContent', $vectors['licenses'][0]['content_json']));
		self::assertNull(
			ContractSchemas::componentErrors('LicenseContent', $vectors['feature_licenses'][0]['content_json']),
		);
		self::assertSame('unlock.schema.json', $openapi['components']['schemas']['UnlockContent']['$ref']);
		self::assertNull(ContractSchemas::componentErrors('UnlockContent', $vectors['unlocks'][0]['content_json']));
		self::assertNotNull(
			ContractSchemas::componentErrors('UnlockContent', $vectors['feature_licenses'][0]['content_json']),
		);
		// El desafío trae «server_time» (sección 8.1).
		self::assertSame(
			['challenge_id', 'nonce', 'expires_at', 'server_time'],
			$openapi['components']['schemas']['ChallengeResponse']['required'],
		);
	}

	/**
	 * El formato de «license_key» que publica el OpenAPI (sección 8.3) acepta y rechaza lo mismo que el
	 * normalizador del servidor. Un código que no lo cumple recibe 404 LICENSE_NOT_FOUND.
	 */
	public function testOpenApiLicenseKeyFormatIsTheFormatOfTheContract(): void
	{
		$example = ContractSchemas::openapi()['paths']['/v1/activations']['post']['requestBody']['content'];
		$request = $example['application/json']['examples']['activar']['value'];
		$complies = function (string $key) use ($request): bool {
			$body = json_encode(['license_key' => $key] + $request, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);
			return ContractSchemas::requestErrors('/v1/activations', $body) === null;
		};
		foreach (
			[
				'K7M-9R3X-6TVP-8CHD',
				'k7m9r3x6tvp8chd',
				' k7m-9r3x-6tvp-8chd ',
				'   K7M9R3X6TVP8CHD',
				'K7m-9R3x-6TvP-8cHd ',
			]
			as $key
		) {
			self::assertTrue($complies($key), $key);
			self::assertSame('K7M-9R3X-6TVP-8CHD', ActivationCode::normalize($key), $key);
		}
		foreach (
			[
				'K7I-9R3X-6TVP-8CHD',
				'K7L-9R3X-6TVP-8CHD',
				'K7O-9R3X-6TVP-8CHD',
				'K70-9R3X-6TVP-8CHD',
				'K71-9R3X-6TVP-8CHD',
				'K7M-9R3X6-TVP-8CHD',
				'K7M9R3X-6TVP-8CHD',
				'K7M 9R3X 6TVP 8CHD',
				'K7M-9R3X-6TVP-8CH',
				'K7M9R3X6TVP8CHDA',
				'ADELPOS-123456789012345',
				'Ｋ7M-9R3X-6TVP-8CHD',
				'',
				"K7M-9R3X-6TVP-8C\nHD",
			]
			as $key
		) {
			self::assertFalse($complies($key), $key);
			self::assertNull(ActivationCode::normalize($key), $key);
		}
	}

	public function testGoReferenceVerifierRunsEveryFixtureCase(): void
	{
		[$found] = self::command(['go', 'version']);
		if ($found !== 0) {
			self::markTestSkipped('Requiere Go para ejecutar el verificador de referencia.');
		}
		// Sin red y sin dependencias externas: solo la biblioteca estándar de Go.
		$environment = ['GOFLAGS' => '-mod=mod', 'GOPROXY' => 'off', 'GOSUMDB' => 'off', 'GOTOOLCHAIN' => 'local'];
		[$status, $output] = self::command(
			['go', 'run', '-C', 'contracts/v1/verify', '.', '../fixtures/vectors.json'],
			$environment,
		);
		self::assertSame(0, $status, $output);
		self::assertStringContainsString(
			'OK: 20 licencias, 17 casos negativos, 10 casos de revisión, 13 estados temporales, ' .
				'4 pruebas de posesión y 3 solicitudes .licreq',
			$output,
		);
		// Y todos los casos de la V1.1, salvo los cobros, que no recalcula.
		self::assertStringContainsString(
			'OK, de la V1.1: 8 licencias con funciones, 10 licencias que solo evalúa el cliente, ' .
				'6 casos negativos de funciones, 39 evaluaciones de funciones, 21 casos para el verificador v1.0.0, ' .
				'1 desbloqueo válido, 23 casos de desbloqueo y 1 caso de reintento.',
			$output,
		);
		// El verificador también pasa sus propias pruebas.
		[$status, $output] = self::command(['go', 'vet', '-C', 'contracts/v1/verify', './...'], $environment);
		self::assertSame(0, $status, $output);
		self::assertSame(
			"module adelpos.example/license-verify\n\ngo 1.22\n",
			file_get_contents(ContractSchemas::directory() . '/verify/go.mod'),
		);
	}
}
