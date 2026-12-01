<?php
declare(strict_types=1);
namespace AdelPos\License\Domain;

/**
 * Cobro del agregado mensual ADEL POS Cloud (contrato §11.5). Componente puro: no consulta la base de datos
 * ni la hora del sistema.
 *
 * Suscripción: los cortes son los de la licencia (su día y su hora ancla, cada mes). El primer pago es
 * proporcional, de la fecha del pago al corte siguiente; los pagos siguientes dentro de la tolerancia suman un
 * mes al precio completo, y uno fuera de ella vuelve a ser proporcional. El corte nunca pasa del vencimiento de
 * la licencia: si pasaría, el pago no se registra y hay que renovar primero la licencia.
 *
 * Perpetua: el ancla es el instante del primer pago. Cada pago dentro de la tolerancia suma un mes al precio
 * completo; uno fuera de ella fija un ancla nueva en el pago.
 */
final class CloudCharge
{
	/** Tolerancia del agregado para registrar el pago siguiente: until + 5 × 24 horas, exclusivo. */
	public const TOLERANCE_DAYS = 5;

	/** Tolerancia que se firma en las condiciones del agregado (contrato §11.5). */
	public const GRACE_DAYS = LicenseContent::ADDON_GRACE_DAYS;

	/**
	 * Lo que cobraría un pago del agregado y cómo quedaría.
	 *
	 * @param array{
	 *     license_type: string,
	 *     expires_at: ?\DateTimeImmutable,
	 *     anchor_day: ?int,
	 *     anchor_local_time: ?string
	 * } $license
	 * @param ?array{until: \DateTimeImmutable, anchor_day: ?int, anchor_local_time: ?string} $addon el agregado
	 *     vigente o vencido, o null si es el primer pago
	 * @param ?int $monthlyPrice precio mensual del agregado en centavos, o null si el catálogo no lo tiene
	 * @return array{
	 *     kind: string,
	 *     prorated: bool,
	 *     days_remaining: ?int,
	 *     days_period: ?int,
	 *     amount: ?int,
	 *     covers_from: \DateTimeImmutable,
	 *     until: \DateTimeImmutable,
	 *     anchor_day: int,
	 *     anchor_local_time: string
	 * }
	 * @throws CloudChargeRefused si el corte pasaría del vencimiento de la suscripción
	 */
	public static function quote(
		array $license,
		?array $addon,
		\DateTimeImmutable $paidAt,
		?int $monthlyPrice,
		string $zone,
	): array {
		$paidAt = $paidAt->setTimezone(new \DateTimeZone('UTC'));
		$kind = 'first';
		if ($addon !== null) {
			$limit = $addon['until']
				->setTimezone(new \DateTimeZone('UTC'))
				->modify('+' . self::TOLERANCE_DAYS * 24 . ' hours');
			$kind = $paidAt < $limit ? 'next' : 'late';
		}
		if ($license['license_type'] === 'subscription') {
			return self::subscription($license, $addon, $kind, $paidAt, $monthlyPrice, $zone);
		}
		if ($license['license_type'] === 'perpetual') {
			return self::perpetual($addon, $kind, $paidAt, $monthlyPrice, $zone);
		}
		throw new \InvalidArgumentException('Only subscriptions and perpetual licenses have the add-on.');
	}

	private static function subscription(
		array $license,
		?array $addon,
		string $kind,
		\DateTimeImmutable $paidAt,
		?int $monthlyPrice,
		string $zone,
	): array {
		$anchorDay = (int) $license['anchor_day'];
		$anchorTime = (string) $license['anchor_local_time'];
		if ($kind === 'next') {
			// En tiempo: un mes más desde el corte que tenía, al precio completo.
			$charge = [
				'kind' => 'next',
				'prorated' => false,
				'days_remaining' => null,
				'days_period' => null,
				'amount' => $monthlyPrice,
				'covers_from' => $addon['until'],
				'until' => CalendarPeriod::addMonths($addon['until'], 1, $zone, $anchorDay, $anchorTime),
			];
		} else {
			// Primer pago, o pago fuera de la tolerancia: proporcional hasta el corte siguiente de la licencia.
			$cuts = CalendarPeriod::cutsAround($paidAt, $zone, $anchorDay, $anchorTime);
			$remaining = CalendarPeriod::calendarDaysBetween($paidAt, $cuts['next'], $zone);
			$period = CalendarPeriod::calendarDaysBetween($cuts['previous'], $cuts['next'], $zone);
			$charge = [
				'kind' => $kind,
				'prorated' => true,
				'days_remaining' => $remaining,
				'days_period' => $period,
				'amount' => $monthlyPrice === null ? null : self::proportional($monthlyPrice, $remaining, $period),
				'covers_from' => $paidAt,
				'until' => $cuts['next'],
			];
		}
		// El corte nunca pasa del periodo pagado de la licencia.
		if ($license['expires_at'] === null || $charge['until'] > $license['expires_at']) {
			throw new CloudChargeRefused('exceeds_license_period');
		}
		return $charge + ['anchor_day' => $anchorDay, 'anchor_local_time' => $anchorTime];
	}

	private static function perpetual(
		?array $addon,
		string $kind,
		\DateTimeImmutable $paidAt,
		?int $monthlyPrice,
		string $zone,
	): array {
		if ($kind === 'next') {
			$anchorDay = (int) $addon['anchor_day'];
			$anchorTime = (string) $addon['anchor_local_time'];
			$from = $addon['until'];
		} else {
			// Primer pago, o fuera de la tolerancia: el ancla es el instante del pago.
			$anchor = CalendarPeriod::anchor($paidAt, $zone);
			$anchorDay = $anchor['day'];
			$anchorTime = $anchor['time'];
			$from = $paidAt;
		}
		return [
			'kind' => $kind,
			'prorated' => false,
			'days_remaining' => null,
			'days_period' => null,
			'amount' => $monthlyPrice,
			'covers_from' => $from,
			'until' => CalendarPeriod::addMonths($from, 1, $zone, $anchorDay, $anchorTime),
			'anchor_day' => $anchorDay,
			'anchor_local_time' => $anchorTime,
		];
	}

	/** precio × días ÷ periodo, redondeado al centavo con la mitad hacia arriba, en enteros. */
	public static function proportional(int $cents, int $days, int $period): int
	{
		if ($cents < 0 || $days < 0 || $period <= 0 || $days > $period) {
			throw new \InvalidArgumentException('Invalid proportion.');
		}
		return intdiv(2 * $cents * $days + $period, 2 * $period);
	}
}
