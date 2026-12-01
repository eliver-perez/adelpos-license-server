<?php
declare(strict_types=1);
namespace AdelPos\License\Tests\Unit;

use AdelPos\License\Application\TimeUnlocks;
use AdelPos\License\Domain\{Jws, LicenseContent, Protocol, UnlockContent};
use AdelPos\License\Tests\ContractSchemas;
use PHPUnit\Framework\TestCase;

/**
 * Contenido del desbloqueo de hora (contrato V1.1, §3 y §9.3; etapa 6, Fase 4): los diez campos en su orden, la
 * vigencia exacta de 24 horas, el «typ» propio del JWS y el nombre del archivo que descarga el panel.
 */
final class UnlockContentTest extends TestCase
{
	private const SERVER = '22222222-2222-4222-8222-222222222222';

	private static function content(string $issuedAt = '2026-11-30T18:00:00.123456Z'): array
	{
		return UnlockContent::create(
			'test',
			'77777777-7777-4777-8777-777777777701',
			'10000000-0000-4000-8000-000000000101',
			'30000000-0000-4000-8000-000000000101',
			self::SERVER,
			'QBDclj1ZjqhgQl7bGqAcZppsXkiD6Da4oeGCVepMWYw',
			new \DateTimeImmutable($issuedAt),
		);
	}

	public function testTheContentHasTheTenFieldsOfTheContractInItsOrder(): void
	{
		$content = self::content();
		self::assertSame(
			[
				'schema_version' => '1.1',
				'product_id' => 'adel_pos',
				'environment' => 'test',
				'unlock_id' => '77777777-7777-4777-8777-777777777701',
				'license_id' => '10000000-0000-4000-8000-000000000101',
				'activation_id' => '30000000-0000-4000-8000-000000000101',
				'server_id' => self::SERVER,
				'installation_public_key' => 'QBDclj1ZjqhgQl7bGqAcZppsXkiD6Da4oeGCVepMWYw',
				'issued_at' => '2026-11-30T18:00:00.123456Z',
				'expires_at' => '2026-12-01T18:00:00.123456Z',
			],
			$content,
		);
		UnlockContent::assertValid($content);
		self::assertNull(ContractSchemas::unlockErrors(Protocol::json($content)));
		// Una hora local con desfase se firma en UTC, y las 24 horas son exactas aunque crucen un cambio de horario.
		$local = UnlockContent::create(
			'production',
			'77777777-7777-4777-8777-777777777702',
			'10000000-0000-4000-8000-000000000101',
			'30000000-0000-4000-8000-000000000101',
			self::SERVER,
			'QBDclj1ZjqhgQl7bGqAcZppsXkiD6Da4oeGCVepMWYw',
			new \DateTimeImmutable('2027-03-13 22:30:00.5', new \DateTimeZone('America/Tijuana')),
		);
		self::assertSame('2027-03-14T06:30:00.500000Z', $local['issued_at']);
		self::assertSame('2027-03-15T06:30:00.500000Z', $local['expires_at']);
		UnlockContent::assertValid($local);
	}

	public function testEveryRuleOfTheContentIsChecked(): void
	{
		$valid = self::content();
		$cases = [
			'campos' => [
				array_diff_key($valid, ['unlock_id' => true]),
				$valid + ['license_revision' => 1],
				array_reverse($valid, true),
			],
			'schema_version' => [['schema_version' => '1.0'] + $valid],
			'product_id' => [['product_id' => 'otro'] + $valid],
			'environment' => [['environment' => 'development'] + $valid],
			'unlock_id' => [
				['unlock_id' => '77777777-7777-1777-8777-777777777701'] + $valid,
				['unlock_id' => '77777777-7777-4777-8777-77777777770A'] + $valid,
			],
			'license_id' => [['license_id' => '10000000-0000-4000-8000-00000000010'] + $valid],
			'activation_id' => [['activation_id' => null] + $valid],
			'server_id' => [
				['server_id' => '22222222-2222-1222-8222-222222222222'] + $valid,
				['server_id' => '9F1C2A3B-0000-4000-8000-00000000000A'] + $valid,
			],
			'installation_public_key' => [
				['installation_public_key' => 'QBDclj1ZjqhgQl7bGqAcZppsXkiD6Da4oeGCVepMWYx'] + $valid,
				['installation_public_key' => 'QBDclj1ZjqhgQl7bGqAcZppsXkiD6Da4oeGCVepMWY'] + $valid,
			],
			'issued_at' => [
				['issued_at' => '2026-11-30T18:00:00Z'] + $valid,
				['issued_at' => '2026-11-30T12:00:00.123456-06:00'] + $valid,
			],
			'expires_at' => [
				['expires_at' => '2026-12-01T18:00:00.123457Z'] + $valid,
				['expires_at' => '2026-12-01T17:59:59.123456Z'] + $valid,
				['expires_at' => '2026-12-01T18:00:00Z'] + $valid,
			],
		];
		foreach ($cases as $field => $contents) {
			foreach ($contents as $index => $content) {
				// Se conserva el orden de los campos: el reemplazo de arriba los mueve al principio.
				if ($field !== 'campos') {
					$content = array_replace(array_fill_keys(UnlockContent::FIELDS, null), $valid, $content);
				}
				try {
					UnlockContent::assertValid($content);
					self::fail($field . ' #' . $index . ' se aceptó');
				} catch (\UnexpectedValueException $error) {
					self::assertSame(
						'El contenido del desbloqueo no cumple el contrato: ' . $field . '.',
						$error->getMessage(),
					);
				}
			}
		}
	}

	public function testTheHeaderTypeIsTheOneOfTheFileAndNoOther(): void
	{
		$pair = sodium_crypto_sign_seed_keypair(str_repeat("\1", 32));
		$secret = sodium_crypto_sign_secretkey($pair);
		$header = static fn(string $jws): string => sodium_base642bin(
			explode('.', $jws)[0],
			SODIUM_BASE64_VARIANT_URLSAFE_NO_PADDING,
		);
		self::assertSame(
			'{"alg":"EdDSA","kid":"llave","typ":"adelpos-unlock+jws"}',
			$header(Jws::sign(self::content(), 'llave', $secret, UnlockContent::JWS_TYPE)),
		);
		// Por omisión, una licencia: el «typ» de siempre.
		self::assertSame(
			'{"alg":"EdDSA","kid":"llave","typ":"adelpos-lic+jws"}',
			$header(Jws::sign(['prueba' => true], 'llave', $secret)),
		);
		self::assertSame('adelpos-lic+jws', LicenseContent::JWS_TYPE);
		// Ningún otro «typ»: el contrato solo define estos dos.
		$this->expectException(\InvalidArgumentException::class);
		Jws::sign(self::content(), 'llave', $secret, 'adelpos-otro+jws');
	}

	public function testTheFileNameUsesTheServerIdAndTheLocalTimeOfTheCustomer(): void
	{
		// 18:00 UTC son las 10:00 en Tijuana en invierno, y las 12:00 en Monterrey.
		self::assertSame(
			'adelpos-desbloqueo-22222222-20261130-1000.unlock',
			TimeUnlocks::filename(self::SERVER, '2026-11-30 18:00:00.123456', 'America/Tijuana'),
		);
		self::assertSame(
			'adelpos-desbloqueo-22222222-20261130-1200.unlock',
			TimeUnlocks::filename(self::SERVER, '2026-11-30 18:00:00.123456', 'America/Monterrey'),
		);
		// En la zona del cliente todavía es el día anterior.
		self::assertSame(
			'adelpos-desbloqueo-9f1c2a3b-20261130-2359.unlock',
			TimeUnlocks::filename(
				'9f1c2a3b-0000-4000-8000-000000000000',
				'2026-12-01 07:59:59.999999',
				'America/Tijuana',
			),
		);
		// Con horario de verano (Tijuana, UTC-7 en julio).
		self::assertSame(
			'adelpos-desbloqueo-22222222-20270715-0530.unlock',
			TimeUnlocks::filename(self::SERVER, '2027-07-15 12:30:00.000000', 'America/Tijuana'),
		);
		// Una zona que ya no existe usa la del panel, como las demás fechas.
		self::assertSame(
			'adelpos-desbloqueo-22222222-20261130-1200.unlock',
			TimeUnlocks::filename(self::SERVER, '2026-11-30 18:00:00.000000', 'Zona/Inexistente'),
		);
	}
}
