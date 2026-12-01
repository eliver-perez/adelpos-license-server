<?php
declare(strict_types=1);
namespace AdelPos\License\Domain;

/**
 * Contenido de la licencia firmada (contrato V1.1, secciones 4 y 4.1): sus campos, su orden y las
 * reglas que debe cumplir. Nada se firma sin pasar antes por assertValid().
 */
final class LicenseContent
{
	public const SCHEMA_VERSION = '1.1';

	/**
	 * Funciones que este servidor firma. En V1.1 la única definida es «cloud» (ADEL POS Cloud). El servidor
	 * nunca firma una función sin su condición ni una condición sin su función.
	 */
	public const FEATURES = ['cloud'];

	/** Origen de una función: la incluye el plan o es un agregado mensual pagado aparte (§4.1). */
	public const FEATURE_SOURCES = ['plan', 'addon'];

	/** Campos exactos de cada condición de «feature_terms», en el orden en que se firman. */
	public const FEATURE_TERMS = ['source', 'until', 'grace_days'];

	/** Tolerancia del agregado mensual de ADEL POS Cloud, en días (contrato §11.5). */
	public const ADDON_GRACE_DAYS = 5;

	/** El contrato fija el producto: este servidor no firma licencias de otro. */
	public const PRODUCT_ID = 'adel_pos';

	/** Valor de «typ» en el encabezado del JWS. */
	public const JWS_TYPE = 'adelpos-lic+jws';

	public const ENVIRONMENTS = ['test', 'production'];

	public const STATUS_REASONS = ['transferred', 'deactivated', 'revoked'];

	/** Campos del contenido, en el orden del ejemplo del contrato. */
	public const FIELDS = [
		'schema_version',
		'product_id',
		'environment',
		'license_id',
		'activation_id',
		'server_id',
		'installation_public_key',
		'licensee_name',
		'license_type',
		'billing_period',
		'license_status',
		'status_reason',
		'license_revision',
		'issued_at',
		'period_starts_at',
		'expires_at',
		'grace_days',
		'updates_until',
		'plan',
		'limits',
		'features',
		'feature_terms',
	];

	/** UUID en minúsculas, como los firma el servidor. También los usa el desbloqueo de hora (UnlockContent). */
	public const UUID = '/\A[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}\z/';
	/** UUID versión 4 en minúsculas: el formato de «server_id» (§2). */
	public const UUID_V4 = '/\A[0-9a-f]{8}-[0-9a-f]{4}-4[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}\z/';
	private const INSTANT = '/\A(\d{4})-(\d{2})-(\d{2})T(\d{2}):(\d{2}):(\d{2})\.\d{6}Z\z/';
	private const KEY = '/\A[a-z][a-z0-9_]{1,63}\z/';

	/**
	 * Comprueba el contenido completo. Si algo no cumple, lanza una excepción que nombra el
	 * campo (nunca su valor) y el llamador revierte la transacción sin firmar.
	 */
	public static function assertValid(array $content): void
	{
		if (array_keys($content) !== self::FIELDS) {
			self::fail('campos');
		}
		self::check($content['schema_version'] === self::SCHEMA_VERSION, 'schema_version');
		self::check($content['product_id'] === self::PRODUCT_ID, 'product_id');
		self::check(in_array($content['environment'], self::ENVIRONMENTS, true), 'environment');
		self::check(self::matches(self::UUID, $content['license_id']), 'license_id');
		self::check(self::matches(self::UUID, $content['activation_id']), 'activation_id');
		self::check(self::matches(self::UUID_V4, $content['server_id']), 'server_id');
		self::check(self::publicKey($content['installation_public_key']), 'installation_public_key');
		self::check(self::text($content['licensee_name'], 190), 'licensee_name');

		$type = $content['license_type'];
		self::check(in_array($type, LicenseTerms::TYPES, true), 'license_type');
		self::check(
			$type === 'subscription'
				? in_array($content['billing_period'], LicenseTerms::BILLING_PERIODS, true)
				: $content['billing_period'] === null,
			'billing_period',
		);

		self::check(in_array($content['license_status'], ['active', 'revoked'], true), 'license_status');
		self::check(
			$content['license_status'] === 'active'
				? $content['status_reason'] === null
				: in_array($content['status_reason'], self::STATUS_REASONS, true),
			'status_reason',
		);
		self::check(is_int($content['license_revision']) && $content['license_revision'] >= 1, 'license_revision');

		self::check(self::instant($content['issued_at']), 'issued_at');
		self::check(self::instant($content['period_starts_at']), 'period_starts_at');
		self::check(self::instant($content['updates_until']), 'updates_until');
		if ($type === 'perpetual') {
			// La perpetua no vence. Sus actualizaciones nunca terminan antes de la activación.
			self::check($content['expires_at'] === null, 'expires_at');
			self::check($content['updates_until'] >= $content['period_starts_at'], 'updates_until');
		} else {
			// Las fechas tienen formato fijo en UTC: compararlas como texto es comparar los instantes.
			self::check(
				self::instant($content['expires_at']) && $content['expires_at'] > $content['period_starts_at'],
				'expires_at',
			);
			self::check($content['updates_until'] === $content['expires_at'], 'updates_until');
		}
		self::check($content['grace_days'] === LicenseTerms::graceDays($type), 'grace_days');

		$plan = $content['plan'];
		self::check(is_array($plan) && array_keys($plan) === ['plan_id', 'name', 'custom'], 'plan');
		self::check(self::matches(self::KEY, $plan['plan_id']), 'plan.plan_id');
		self::check(self::text($plan['name'], 190), 'plan.name');
		self::check(is_bool($plan['custom']), 'plan.custom');

		$limits = $content['limits'];
		self::check(is_array($limits) && array_keys($limits) === array_keys(LicenseTerms::LIMITS), 'limits');
		foreach ($limits as $name => $value) {
			self::check(is_int($value) && $value >= 0 && $value <= LicenseTerms::MAX_LIMIT, 'limits.' . $name);
		}

		// «features» y «feature_terms» siempre son objetos JSON, aunque estén vacíos: nunca listas.
		self::check($content['features'] instanceof \stdClass, 'features');
		self::check($content['feature_terms'] instanceof \stdClass, 'feature_terms');
		$features = get_object_vars($content['features']);
		$terms = get_object_vars($content['feature_terms']);
		foreach ($features as $key => $enabled) {
			self::check(self::matches(self::KEY, (string) $key) && $enabled === true, 'features');
			self::check(in_array((string) $key, self::FEATURES, true), 'features');
		}
		// Las mismas claves en los dos objetos, ni una más ni una menos.
		$featureKeys = array_map('strval', array_keys($features));
		$termKeys = array_map('strval', array_keys($terms));
		sort($featureKeys);
		sort($termKeys);
		self::check($featureKeys === $termKeys, 'feature_terms');
		foreach ($terms as $key => $condition) {
			self::assertFeatureTerms($content, (string) $key, $condition);
		}
	}

	/**
	 * La condición de «cloud» en «feature_terms» (§4.1): exactamente source, until y grace_days, con los valores
	 * que el servidor firma según el tipo de licencia (§11.5): una perpetua nunca la tiene por plan y una prueba
	 * nunca como agregado; por plan, la tolerancia es la de la licencia (5 en suscripción, 0 en prueba) y como
	 * agregado, 5, así que siempre queda entre 0 y 30; y, salvo en una perpetua, nunca vale después del
	 * vencimiento de la licencia. Es la única función que este servidor firma (las demás claves ya se
	 * rechazaron).
	 */
	private static function assertFeatureTerms(array $content, string $key, mixed $condition): void
	{
		$field = 'feature_terms.' . $key;
		self::check(is_array($condition) && array_keys($condition) === self::FEATURE_TERMS, $field);
		self::check(in_array($condition['source'], self::FEATURE_SOURCES, true), $field . '.source');
		self::check(self::instant($condition['until']), $field . '.until');
		$type = $content['license_type'];
		$source = $condition['source'];
		self::check(!($type === 'perpetual' && $source === 'plan'), $field . '.source');
		self::check(!($type === 'trial' && $source === 'addon'), $field . '.source');
		$grace = $source === 'plan' ? $content['grace_days'] : self::ADDON_GRACE_DAYS;
		self::check($condition['grace_days'] === $grace, $field . '.grace_days');
		if ($type !== 'perpetual') {
			self::check($condition['until'] <= $content['expires_at'], $field . '.until');
		}
	}

	private static function check(bool $valid, string $field): void
	{
		if (!$valid) {
			self::fail($field);
		}
	}

	private static function fail(string $field): never
	{
		throw new \UnexpectedValueException('El contenido de la licencia no cumple el contrato: ' . $field . '.');
	}

	private static function matches(string $pattern, mixed $value): bool
	{
		return is_string($value) && preg_match($pattern, $value) === 1;
	}

	private static function text(mixed $value, int $maximum): bool
	{
		return is_string($value) &&
			trim($value) !== '' &&
			mb_check_encoding($value, 'UTF-8') &&
			mb_strlen($value) <= $maximum &&
			preg_match('/[\x00-\x1f\x7f]/', $value) !== 1;
	}

	/** Llave pública Ed25519 de 32 bytes en base64url sin relleno, en su forma canónica (§2 y §3). */
	public static function publicKey(mixed $value): bool
	{
		if (!self::matches('/\A[A-Za-z0-9_-]{43}\z/', $value)) {
			return false;
		}
		try {
			$bytes = sodium_base642bin($value, SODIUM_BASE64_VARIANT_URLSAFE_NO_PADDING);
		} catch (\SodiumException) {
			return false;
		}
		return strlen($bytes) === 32 && Protocol::encode($bytes) === $value;
	}

	/** Instante en UTC con seis decimales y terminado en «Z», como firma siempre el servidor (§3). */
	public static function instant(mixed $value): bool
	{
		if (!is_string($value) || preg_match(self::INSTANT, $value, $parts) !== 1) {
			return false;
		}
		return checkdate((int) $parts[2], (int) $parts[3], (int) $parts[1]) &&
			(int) $parts[4] <= 23 &&
			(int) $parts[5] <= 59 &&
			(int) $parts[6] <= 59;
	}
}
