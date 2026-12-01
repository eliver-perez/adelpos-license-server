<?php
declare(strict_types=1);
namespace AdelPos\License\Domain;

/**
 * Contenido del desbloqueo de hora firmado (contrato V1.1, secciones 3 y 9.3): sus diez campos, su orden y las
 * reglas que debe cumplir. Viaja como JWS Compact con «typ» «adelpos-unlock+jws», firmado con la misma llave
 * activa del entorno que las licencias. Nada se firma sin pasar antes por assertValid().
 */
final class UnlockContent
{
	/** El desbloqueo de hora existe desde la 1.1. */
	public const SCHEMA_VERSION = '1.1';

	/** Valor de «typ» en el encabezado del JWS. Un receptor que espera una licencia lo rechaza, y al revés. */
	public const JWS_TYPE = 'adelpos-unlock+jws';

	/** Vigencia exacta: «expires_at» es «issued_at» + 24 horas (§9.3). */
	public const VALIDITY = 'PT24H';

	/** Campos del contenido, en el orden del ejemplo del contrato. */
	public const FIELDS = [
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
	];

	/**
	 * Contenido de un desbloqueo para una activación, firmado en el instante $issuedAt (la hora del servidor). Los
	 * identificadores van en minúsculas, como los guarda el servidor, y los instantes con seis decimales en UTC.
	 */
	public static function create(
		string $environment,
		string $unlockId,
		string $licenseId,
		string $activationId,
		string $serverId,
		string $installationPublicKey,
		\DateTimeImmutable $issuedAt,
	): array {
		$issued = $issuedAt->setTimezone(new \DateTimeZone('UTC'));
		return [
			'schema_version' => self::SCHEMA_VERSION,
			'product_id' => LicenseContent::PRODUCT_ID,
			'environment' => $environment,
			'unlock_id' => $unlockId,
			'license_id' => $licenseId,
			'activation_id' => $activationId,
			'server_id' => $serverId,
			'installation_public_key' => $installationPublicKey,
			'issued_at' => self::format($issued),
			'expires_at' => self::format(self::expiry($issued)),
		];
	}

	/** Fin exclusivo de la vigencia de un desbloqueo firmado en $issuedAt: 24 horas exactas después. */
	public static function expiry(\DateTimeImmutable $issuedAt): \DateTimeImmutable
	{
		return $issuedAt->setTimezone(new \DateTimeZone('UTC'))->add(new \DateInterval(self::VALIDITY));
	}

	/**
	 * Comprueba el contenido completo. Si algo no cumple, lanza una excepción que nombra el campo (nunca su
	 * valor) y el llamador revierte la transacción sin firmar.
	 */
	public static function assertValid(array $content): void
	{
		if (array_keys($content) !== self::FIELDS) {
			self::fail('campos');
		}
		self::check($content['schema_version'] === self::SCHEMA_VERSION, 'schema_version');
		self::check($content['product_id'] === LicenseContent::PRODUCT_ID, 'product_id');
		self::check(in_array($content['environment'], LicenseContent::ENVIRONMENTS, true), 'environment');
		// El servidor crea cada «unlock_id» como un UUID versión 4 nuevo.
		self::check(self::matches(LicenseContent::UUID_V4, $content['unlock_id']), 'unlock_id');
		self::check(self::matches(LicenseContent::UUID, $content['license_id']), 'license_id');
		self::check(self::matches(LicenseContent::UUID, $content['activation_id']), 'activation_id');
		self::check(self::matches(LicenseContent::UUID_V4, $content['server_id']), 'server_id');
		self::check(LicenseContent::publicKey($content['installation_public_key']), 'installation_public_key');
		self::check(LicenseContent::instant($content['issued_at']), 'issued_at');
		// «expires_at» es exactamente el texto de «issued_at» + 24 horas: así también tiene el formato de §3.
		$issued = new \DateTimeImmutable($content['issued_at'], new \DateTimeZone('UTC'));
		self::check($content['expires_at'] === self::format(self::expiry($issued)), 'expires_at');
	}

	private static function format(\DateTimeImmutable $instant): string
	{
		return $instant->format('Y-m-d\TH:i:s.u\Z');
	}

	private static function check(bool $valid, string $field): void
	{
		if (!$valid) {
			self::fail($field);
		}
	}

	private static function fail(string $field): never
	{
		throw new \UnexpectedValueException('El contenido del desbloqueo no cumple el contrato: ' . $field . '.');
	}

	private static function matches(string $pattern, mixed $value): bool
	{
		return is_string($value) && preg_match($pattern, $value) === 1;
	}
}
