<?php
declare(strict_types=1);
namespace AdelPos\License\Domain;

/**
 * Estado de ADEL POS Cloud de una licencia en el panel (etapa 6, Fase 6), con la hora del servidor: incluida en el
 * plan, agregado mensual, vencida (pasada su tolerancia, §4.1 condición 4) o no la tiene. Es lo que ve el
 * propietario; AD-EL POS y ADEL POS Cloud lo calculan con su propia hora y las demás condiciones del §4.1.
 */
final class CloudState
{
	public const PLAN = 'plan';
	public const ADDON = 'addon';
	public const EXPIRED = 'expired';
	public const NONE = 'none';

	public const LABELS = [
		self::PLAN => 'Incluida en el plan',
		self::ADDON => 'Agregado mensual',
		self::EXPIRED => 'Vencida',
		self::NONE => 'No la tiene',
	];

	/** Tono de la insignia, con los colores de estado del panel (docs/PANEL.md, sección 5). */
	public const TONES = [
		self::PLAN => 'green',
		self::ADDON => 'blue',
		self::EXPIRED => 'red',
		self::NONE => 'outline',
	];

	/** La licencia necesita cloud_source, cloud_until y cloud_grace_days (UTC, como en la base). */
	public static function of(array $license, \DateTimeImmutable $now): string
	{
		$source = $license['cloud_source'] ?? null;
		if ($source === null) {
			return self::NONE;
		}
		$graceEnd = LicenseState::graceLimit($license['cloud_until'], (int) $license['cloud_grace_days']);
		if ($now >= $graceEnd) {
			return self::EXPIRED;
		}
		return $source === 'addon' ? self::ADDON : self::PLAN;
	}

	/** Fin de la tolerancia de la función: until + grace_days × 24 horas, o null si no la tiene. */
	public static function graceEnd(array $license): ?\DateTimeImmutable
	{
		if (($license['cloud_source'] ?? null) === null) {
			return null;
		}
		return LicenseState::graceLimit($license['cloud_until'], (int) $license['cloud_grace_days']);
	}

	/**
	 * Hasta cuándo conserva la licencia ADEL POS Cloud por plan aunque su plan ya no la incluya (contrato §11.5,
	 * C4): porque el plan dejó de incluirla en el catálogo, o porque la licencia cambió a un plan que no la incluye y
	 * la conserva hasta su vencimiento pagado. Null si no es el caso. Antes de ese instante el agregado no se puede
	 * activar ni cobrar, ni con una fecha de pago anterior a él.
	 */
	public static function keptByPlanUntil(array $license, bool $planIncludes): ?\DateTimeImmutable
	{
		if (($license['cloud_source'] ?? null) !== self::PLAN || $planIncludes) {
			return null;
		}
		return LicenseState::instant($license['cloud_until']);
	}

	/**
	 * Motivo por el que no se vende el agregado mientras tanto (contrato §11.5, C4). Es el mismo en el panel y en el
	 * servidor, con el until en la zona del cliente y el formato de fechas del panel.
	 */
	public static function keptByPlanReason(\DateTimeImmutable $until, string $zone): string
	{
		$local = $until->setTimezone(new \DateTimeZone($zone));
		return 'Incluida en el plan hasta el ' .
			$local->format('d/m/Y · H:i') .
			' ' .
			$zone .
			'; el agregado se puede activar después.';
	}

	/**
	 * Próximo corte: con el agregado, su until (cuando toca el pago siguiente). Sin él, en una suscripción
	 * activada, el corte siguiente de la licencia, que es hasta donde cobraría un primer pago proporcional; en una
	 * perpetua no hay corte hasta el primer pago.
	 */
	public static function nextCut(array $license, \DateTimeImmutable $now, string $zone): ?\DateTimeImmutable
	{
		if (($license['cloud_source'] ?? null) === 'addon') {
			return LicenseState::instant($license['cloud_until']);
		}
		if ($license['license_type'] !== 'subscription' || $license['anchor_day'] === null) {
			return null;
		}
		return CalendarPeriod::cutsAround(
			$now,
			$zone,
			(int) $license['anchor_day'],
			$license['anchor_local_time'],
		)['next'];
	}
}
