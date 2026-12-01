<?php
declare(strict_types=1);
namespace AdelPos\License\Domain;

/**
 * JWS Compact con el encabezado exacto del contrato (sección 3). Con la misma llave se firman dos tipos de archivo,
 * que se distinguen por «typ»: la licencia («adelpos-lic+jws», por omisión) y el desbloqueo de hora
 * («adelpos-unlock+jws», §9.3). Ningún otro.
 */
final class Jws
{
	/** Los únicos valores de «typ» que define el contrato. */
	public const TYPES = [LicenseContent::JWS_TYPE, UnlockContent::JWS_TYPE];

	public static function sign(
		array $payload,
		string $kid,
		string $secret,
		string $type = LicenseContent::JWS_TYPE,
	): string {
		if (!in_array($type, self::TYPES, true)) {
			throw new \InvalidArgumentException('Unknown signed file type.');
		}
		$message =
			Protocol::encode(Protocol::json(['alg' => 'EdDSA', 'kid' => $kid, 'typ' => $type])) .
			'.' .
			Protocol::encode(Protocol::json($payload));
		return $message . '.' . Protocol::encode(sodium_crypto_sign_detached($message, $secret));
	}
}
