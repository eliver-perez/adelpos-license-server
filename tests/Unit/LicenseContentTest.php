<?php
declare(strict_types=1);
namespace AdelPos\License\Tests\Unit;

use AdelPos\License\Config;
use AdelPos\License\Domain\LicenseContent;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/** Reglas del contenido firmado (contrato V1.1, secciones 4 y 4.1): lo que no las cumple no se firma. */
final class LicenseContentTest extends TestCase
{
	/** El ejemplo de la sección 4 del contrato, con identificadores de prueba. */
	public static function subscription(): array
	{
		return [
			'schema_version' => '1.1',
			'product_id' => 'adel_pos',
			'environment' => 'production',
			'license_id' => '11111111-1111-4111-8111-111111111111',
			'activation_id' => '33333333-3333-4333-8333-333333333333',
			'server_id' => '22222222-2222-4222-8222-222222222222',
			'installation_public_key' => str_repeat('A', 43),
			'licensee_name' => 'Restaurante de Pruebas, S.A. de C.V.',
			'license_type' => 'subscription',
			'billing_period' => 'monthly',
			'license_status' => 'active',
			'status_reason' => null,
			'license_revision' => 7,
			'issued_at' => '2026-11-16T06:30:00.000000Z',
			'period_starts_at' => '2026-11-16T06:30:00.000000Z',
			'expires_at' => '2026-12-16T06:30:00.000000Z',
			'grace_days' => 5,
			'updates_until' => '2026-12-16T06:30:00.000000Z',
			'plan' => ['plan_id' => 'elemental', 'name' => 'Plan elemental', 'custom' => false],
			'limits' => ['cash_registers' => 3, 'order_takers' => 3, 'kitchen_displays' => 3],
			'features' => new \stdClass(),
			'feature_terms' => new \stdClass(),
		];
	}

	/** El ejemplo del contrato con ADEL POS Cloud incluida en el plan (§4 y §11.5). */
	public static function cloudByPlan(): array
	{
		return array_replace(self::subscription(), [
			'features' => (object) ['cloud' => true],
			'feature_terms' => (object) [
				'cloud' => ['source' => 'plan', 'until' => '2026-12-16T06:30:00.000000Z', 'grace_days' => 5],
			],
		]);
	}

	/** Una perpetua con el agregado mensual. */
	public static function perpetualAddon(): array
	{
		return array_replace(self::perpetual(), [
			'features' => (object) ['cloud' => true],
			'feature_terms' => (object) [
				'cloud' => ['source' => 'addon', 'until' => '2027-01-03T18:00:00.000000Z', 'grace_days' => 5],
			],
		]);
	}

	/** Una prueba cuyo plan incluye ADEL POS Cloud: sin tolerancia, como la prueba. */
	public static function trialByPlan(): array
	{
		return array_replace(self::trial(), [
			'features' => (object) ['cloud' => true],
			'feature_terms' => (object) [
				'cloud' => ['source' => 'plan', 'until' => '2026-12-01T06:30:00.000000Z', 'grace_days' => 0],
			],
		]);
	}

	/** Una condición de ADEL POS Cloud en una suscripción, con $changes aplicados. */
	private static function cloudTerms(array $changes, array $base = []): array
	{
		$content = $base === [] ? self::cloudByPlan() : $base;
		$content['feature_terms'] = (object) [
			'cloud' => array_replace((array) get_object_vars($content['feature_terms'])['cloud'], $changes),
		];
		return $content;
	}

	public static function perpetual(): array
	{
		return array_replace(self::subscription(), [
			'license_type' => 'perpetual',
			'billing_period' => null,
			'expires_at' => null,
			'grace_days' => 0,
			'updates_until' => '2027-05-16T06:30:00.000000Z',
		]);
	}

	public static function trial(): array
	{
		return array_replace(self::subscription(), [
			'license_type' => 'trial',
			'billing_period' => null,
			'expires_at' => '2026-12-01T06:30:00.000000Z',
			'grace_days' => 0,
			'updates_until' => '2026-12-01T06:30:00.000000Z',
		]);
	}

	public function testTheContractExampleAndEveryLicenseTypeAreValid(): void
	{
		$this->expectNotToPerformAssertions();
		LicenseContent::assertValid(self::subscription());
		LicenseContent::assertValid(self::perpetual());
		LicenseContent::assertValid(self::trial());
		foreach (['quarterly', 'semiannual', 'annual'] as $period) {
			LicenseContent::assertValid(array_replace(self::subscription(), ['billing_period' => $period]));
		}
		// Perpetua sin actualizaciones: terminan en la activación misma.
		LicenseContent::assertValid(
			array_replace(self::perpetual(), ['updates_until' => '2026-11-16T06:30:00.000000Z']),
		);
		// Las tres revisiones de cierre.
		foreach (LicenseContent::STATUS_REASONS as $reason) {
			LicenseContent::assertValid(
				array_replace(self::subscription(), ['license_status' => 'revoked', 'status_reason' => $reason]),
			);
		}
		// Entorno de pruebas y licencia personalizada con cupos en los extremos.
		LicenseContent::assertValid(
			array_replace(self::subscription(), [
				'environment' => 'test',
				'plan' => ['plan_id' => 'basico', 'name' => 'Plan básico', 'custom' => true],
				'limits' => ['cash_registers' => 0, 'order_takers' => 999, 'kitchen_displays' => 1],
			]),
		);
	}

	public function testAdelPosCloudIsSignedWithItsTermsInEveryCaseOfTheContract(): void
	{
		$this->expectNotToPerformAssertions();
		// Contrato §11.5: por plan en una suscripción (hasta su vencimiento, 5 días) y en una prueba (0 días);
		// como agregado en una suscripción (un corte que no pasa del vencimiento) y en una perpetua.
		LicenseContent::assertValid(self::cloudByPlan());
		LicenseContent::assertValid(self::trialByPlan());
		LicenseContent::assertValid(self::perpetualAddon());
		LicenseContent::assertValid(self::cloudTerms(['source' => 'addon', 'until' => '2026-12-01T16:00:00.000000Z']));
		// Por plan, con el vencimiento que tenía cuando el plan dejó de incluirla (antes del vencimiento actual).
		LicenseContent::assertValid(self::cloudTerms(['until' => '2026-11-30T06:30:00.000000Z']));
		// Un cierre conserva la función y sus condiciones.
		LicenseContent::assertValid(
			array_replace(self::cloudByPlan(), ['license_status' => 'revoked', 'status_reason' => 'transferred']),
		);
		// El agregado vencido se sigue firmando tal como está.
		LicenseContent::assertValid(
			self::cloudTerms(['source' => 'addon', 'until' => '2026-10-16T06:30:00.000000Z'], self::perpetualAddon()),
		);
	}

	public function testFieldsAreExactlyTheContractOnesInTheContractOrder(): void
	{
		self::assertSame(LicenseContent::FIELDS, array_keys(self::subscription()));
		// Los 21 campos de la 1.0 y, al final, «feature_terms» (nuevo en 1.1).
		self::assertCount(22, LicenseContent::FIELDS);
		self::assertSame('feature_terms', LicenseContent::FIELDS[21]);
		self::assertSame('1.1', LicenseContent::SCHEMA_VERSION);
		self::assertSame(LicenseContent::ENVIRONMENTS, Config::LICENSE_ENVIRONMENTS);
		$content = self::subscription();
		$missing = $content;
		unset($missing['status_reason']);
		$reordered = ['product_id' => $content['product_id']] + $content;
		foreach ([$missing, $content + ['extra' => 1], $reordered, []] as $invalid) {
			try {
				LicenseContent::assertValid($invalid);
				self::fail('Accepted a different set or order of fields');
			} catch (\UnexpectedValueException $error) {
				self::assertSame('El contenido de la licencia no cumple el contrato: campos.', $error->getMessage());
			}
		}
	}

	/**
	 * Cada caso: tipo de licencia de partida, cambios que la vuelven inválida y campo que debe
	 * nombrar el error. El cuarto elemento, false, marca las reglas que solo comprueba el
	 * servidor porque un esquema JSON no puede expresarlas (ver ContractFilesTest).
	 *
	 * @return list<array{0: string, 1: array<string, mixed>, 2: string, 3?: bool}>
	 */
	public static function invalidCases(): array
	{
		return [
			// El servidor firma «1.1»: nunca una 1.0, aunque el esquema publicado la admita.
			['subscription', ['schema_version' => '1.0'], 'schema_version', false],
			['subscription', ['schema_version' => '1.2'], 'schema_version'],
			['subscription', ['schema_version' => 1.1], 'schema_version'],
			['subscription', ['product_id' => 'producto_prueba'], 'product_id'],
			['subscription', ['environment' => 'testing'], 'environment'],
			['subscription', ['environment' => 'development'], 'environment'],
			['subscription', ['license_id' => '11111111-1111-4111-8111-11111111111'], 'license_id'],
			['subscription', ['license_id' => strtoupper('aaaaaaaa-1111-4111-8111-111111111111')], 'license_id'],
			['subscription', ['activation_id' => null], 'activation_id'],
			// server_id: UUID versión 4, en minúsculas.
			['subscription', ['server_id' => '22222222-2222-1222-8222-222222222222'], 'server_id'],
			['subscription', ['server_id' => '22222222-2222-4222-7222-222222222222'], 'server_id'],
			['subscription', ['server_id' => 'AAAAAAAA-2222-4222-8222-222222222222'], 'server_id'],
			['subscription', ['installation_public_key' => str_repeat('A', 42)], 'installation_public_key'],
			['subscription', ['installation_public_key' => str_repeat('A', 44)], 'installation_public_key'],
			['subscription', ['installation_public_key' => str_repeat('A', 42) . '='], 'installation_public_key'],
			// 43 caracteres válidos, pero codificación no canónica de 32 bytes.
			['subscription', ['installation_public_key' => str_repeat('A', 42) . 'B'], 'installation_public_key'],
			['subscription', ['licensee_name' => ''], 'licensee_name'],
			['subscription', ['licensee_name' => '   '], 'licensee_name'],
			['subscription', ['licensee_name' => "Nombre\x01"], 'licensee_name'],
			['subscription', ['licensee_name' => str_repeat('ñ', 191)], 'licensee_name'],
			['subscription', ['licensee_name' => null], 'licensee_name'],
			['subscription', ['license_type' => 'demo'], 'license_type'],
			['subscription', ['billing_period' => null], 'billing_period'],
			['subscription', ['billing_period' => 'weekly'], 'billing_period'],
			['perpetual', ['billing_period' => 'monthly'], 'billing_period'],
			['trial', ['billing_period' => 'monthly'], 'billing_period'],
			['subscription', ['license_status' => 'expired'], 'license_status'],
			['subscription', ['license_status' => 'grace'], 'license_status'],
			['subscription', ['status_reason' => 'deactivated'], 'status_reason'],
			['subscription', ['license_status' => 'revoked'], 'status_reason'],
			['subscription', ['license_status' => 'revoked', 'status_reason' => 'expired'], 'status_reason'],
			['subscription', ['license_revision' => 0], 'license_revision'],
			['subscription', ['license_revision' => '7'], 'license_revision'],
			['subscription', ['license_revision' => 7.0], 'license_revision', false],
			// Instantes: UTC, con seis decimales y terminados en «Z».
			['subscription', ['issued_at' => '2026-11-16T06:30:00Z'], 'issued_at', false],
			['subscription', ['issued_at' => '2026-11-16T06:30:00.000000+00:00'], 'issued_at'],
			['subscription', ['issued_at' => '2026-11-16 06:30:00.000000Z'], 'issued_at'],
			['subscription', ['issued_at' => '2026-02-30T06:30:00.000000Z'], 'issued_at', false],
			['subscription', ['issued_at' => '2026-11-16T24:00:00.000000Z'], 'issued_at'],
			['subscription', ['period_starts_at' => null], 'period_starts_at'],
			['subscription', ['updates_until' => null], 'updates_until'],
			['subscription', ['expires_at' => null], 'expires_at'],
			['trial', ['expires_at' => null], 'expires_at'],
			['perpetual', ['expires_at' => '2027-05-16T06:30:00.000000Z'], 'expires_at'],
			// El vencimiento es posterior al inicio del periodo.
			['subscription', ['expires_at' => '2026-11-16T06:30:00.000000Z'], 'expires_at', false],
			['subscription', ['expires_at' => '2026-11-01T06:30:00.000000Z'], 'expires_at', false],
			// Suscripción y prueba: las actualizaciones terminan con la vigencia.
			['subscription', ['updates_until' => '2027-01-16T06:30:00.000000Z'], 'updates_until', false],
			['trial', ['updates_until' => '2026-12-16T06:30:00.000000Z'], 'updates_until', false],
			['perpetual', ['updates_until' => '2026-11-16T06:29:59.999999Z'], 'updates_until', false],
			['subscription', ['grace_days' => 15], 'grace_days'],
			['subscription', ['grace_days' => 0], 'grace_days'],
			['subscription', ['grace_days' => '5'], 'grace_days'],
			['perpetual', ['grace_days' => 5], 'grace_days'],
			['trial', ['grace_days' => 5], 'grace_days'],
			['subscription', ['plan' => 'elemental'], 'plan'],
			['subscription', ['plan' => ['plan_id' => 'elemental', 'name' => 'Plan elemental']], 'plan'],
			[
				'subscription',
				['plan' => ['name' => 'Plan elemental', 'plan_id' => 'elemental', 'custom' => false]],
				'plan',
				false,
			],
			[
				'subscription',
				['plan' => ['plan_id' => 'Elemental', 'name' => 'Plan elemental', 'custom' => false]],
				'plan.plan_id',
			],
			['subscription', ['plan' => ['plan_id' => 'elemental', 'name' => '', 'custom' => false]], 'plan.name'],
			[
				'subscription',
				['plan' => ['plan_id' => 'elemental', 'name' => 'Plan elemental', 'custom' => 0]],
				'plan.custom',
			],
			['subscription', ['limits' => ['cash_registers' => 3, 'order_takers' => 3]], 'limits'],
			[
				'subscription',
				['limits' => ['order_takers' => 3, 'cash_registers' => 3, 'kitchen_displays' => 3]],
				'limits',
				false,
			],
			[
				'subscription',
				['limits' => ['cash_registers' => -1, 'order_takers' => 3, 'kitchen_displays' => 3]],
				'limits.cash_registers',
			],
			[
				'subscription',
				['limits' => ['cash_registers' => 3, 'order_takers' => 1000, 'kitchen_displays' => 3]],
				'limits.order_takers',
			],
			// En V1 no existe «sin límite».
			[
				'subscription',
				['limits' => ['cash_registers' => 3, 'order_takers' => 3, 'kitchen_displays' => null]],
				'limits.kitchen_displays',
			],
			[
				'subscription',
				['limits' => ['cash_registers' => '3', 'order_takers' => 3, 'kitchen_displays' => 3]],
				'limits.cash_registers',
			],
			// «features» es un objeto con «clave → true»: nunca una lista ni un valor falso.
			['subscription', ['features' => []], 'features'],
			['subscription', ['features' => ['modulo_uno' => true]], 'features', false],
			['subscription', ['features' => (object) ['modulo_uno' => false]], 'features'],
			['subscription', ['features' => (object) ['modulo_uno' => 1]], 'features'],
			['subscription', ['features' => (object) ['Modulo' => true]], 'features'],
			['subscription', ['features' => (object) ['m' => true]], 'features'],
			// Este servidor solo firma «cloud»: cualquier otra clave, aunque traiga su condición.
			[
				'subscription',
				[
					'features' => (object) ['modulo_uno' => true],
					'feature_terms' => (object) [
						'modulo_uno' => [
							'source' => 'plan',
							'until' => '2026-12-16T06:30:00.000000Z',
							'grace_days' => 5,
						],
					],
				],
				'features',
				false,
			],
			// El valor de «cloud» en «features» es siempre true, como el de cualquier función.
			['cloudByPlan', ['features' => (object) ['cloud' => false]], 'features'],
			['cloudByPlan', ['features' => (object) ['cloud' => 1]], 'features'],
			// «feature_terms» es un objeto con las mismas claves que «features», ni una más ni una menos.
			['subscription', ['feature_terms' => []], 'feature_terms'],
			['subscription', ['feature_terms' => ['cloud' => []]], 'feature_terms'],
			['cloudByPlan', ['feature_terms' => new \stdClass()], 'feature_terms', false],
			['cloudByPlan', ['features' => new \stdClass()], 'feature_terms', false],
			// Cada condición tiene exactamente source, until y grace_days, en ese orden.
			['cloudByPlan', ['feature_terms' => (object) ['cloud' => 'plan']], 'feature_terms.cloud'],
			['cloudByPlan', ['feature_terms' => (object) ['cloud' => true]], 'feature_terms.cloud'],
			[
				'cloudByPlan',
				[
					'feature_terms' => (object) [
						'cloud' => ['source' => 'plan', 'until' => '2026-12-16T06:30:00.000000Z'],
					],
				],
				'feature_terms.cloud',
			],
			[
				'cloudByPlan',
				[
					'feature_terms' => (object) [
						'cloud' => [
							'source' => 'plan',
							'until' => '2026-12-16T06:30:00.000000Z',
							'grace_days' => 5,
							'extra' => 1,
						],
					],
				],
				'feature_terms.cloud',
			],
			[
				'cloudByPlan',
				[
					'feature_terms' => (object) [
						'cloud' => ['until' => '2026-12-16T06:30:00.000000Z', 'source' => 'plan', 'grace_days' => 5],
					],
				],
				'feature_terms.cloud',
				false,
			],
			// El servidor solo firma «plan» o «addon»; el esquema, como el cliente, admite cualquier texto no vacío
			// (contrato §4.1, C1 y C2).
			['cloudByPlan', self::termsChange(['source' => 'gift']), 'feature_terms.cloud.source', false],
			['cloudByPlan', self::termsChange(['source' => '']), 'feature_terms.cloud.source'],
			['cloudByPlan', self::termsChange(['source' => null]), 'feature_terms.cloud.source'],
			['cloudByPlan', self::termsChange(['until' => null]), 'feature_terms.cloud.until'],
			['cloudByPlan', self::termsChange(['until' => '2026-12-16T06:30:00Z']), 'feature_terms.cloud.until', false],
			['cloudByPlan', self::termsChange(['until' => '2026-12-16 06:30:00.000000']), 'feature_terms.cloud.until'],
			['cloudByPlan', self::termsChange(['grace_days' => 31]), 'feature_terms.cloud.grace_days'],
			['cloudByPlan', self::termsChange(['grace_days' => -1]), 'feature_terms.cloud.grace_days'],
			['cloudByPlan', self::termsChange(['grace_days' => '5']), 'feature_terms.cloud.grace_days'],
			// Lo que el servidor firma según el tipo de licencia (§11.5).
			['perpetualAddon', self::termsChange(['source' => 'plan']), 'feature_terms.cloud.source', false],
			['trialByPlan', self::termsChange(['source' => 'addon']), 'feature_terms.cloud.source', false],
			['cloudByPlan', self::termsChange(['grace_days' => 0]), 'feature_terms.cloud.grace_days', false],
			['trialByPlan', self::termsChange(['grace_days' => 5]), 'feature_terms.cloud.grace_days', false],
			[
				'cloudByPlan',
				self::termsChange(['source' => 'addon', 'grace_days' => 3]),
				'feature_terms.cloud.grace_days',
				false,
			],
			// Fuera de una perpetua, nunca después del vencimiento de la licencia.
			[
				'cloudByPlan',
				self::termsChange(['until' => '2026-12-16T06:30:00.000001Z']),
				'feature_terms.cloud.until',
				false,
			],
			[
				'trialByPlan',
				self::termsChange(['until' => '2026-12-02T06:30:00.000000Z', 'grace_days' => 0]),
				'feature_terms.cloud.until',
				false,
			],
		];
	}

	/** Cambios de la condición de «cloud», partiendo de la del caso. */
	private static function termsChange(array $changes): array
	{
		return ['__terms' => $changes];
	}

	/** @return iterable<string, array{0: string, 1: string, 2: array<string, mixed>, 3: string}> */
	public static function invalidContents(): iterable
	{
		foreach (self::invalidCases() as $index => $case) {
			[$base, $changes, $field] = $case;
			yield $index . ' ' . $field => [$base, $field, $changes, $field];
		}
	}

	#[DataProvider('invalidContents')]
	public function testAnyRuleBrokenNamesItsFieldAndIsNotAccepted(
		string $base,
		string $label,
		array $changes,
		string $field,
	): void {
		$content = self::applyCase($base, $changes);
		try {
			LicenseContent::assertValid($content);
			self::fail('Accepted invalid content: ' . $label);
		} catch (\UnexpectedValueException $error) {
			self::assertSame(
				'El contenido de la licencia no cumple el contrato: ' . $field . '.',
				$error->getMessage(),
			);
		}
	}

	/** El contenido de un caso: el de su tipo con los cambios, o con su condición de «cloud» cambiada. */
	public static function applyCase(string $base, array $changes): array
	{
		if (isset($changes['__terms'])) {
			return self::cloudTerms($changes['__terms'], self::$base());
		}
		return array_replace(self::$base(), $changes);
	}

	public function testTheErrorNeverRepeatsTheValue(): void
	{
		try {
			LicenseContent::assertValid(array_replace(self::subscription(), ['licensee_name' => "Secreto\x00"]));
			self::fail('Accepted invalid content');
		} catch (\UnexpectedValueException $error) {
			self::assertStringNotContainsString('Secreto', $error->getMessage());
		}
	}
}
