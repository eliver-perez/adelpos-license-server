<?php
declare(strict_types=1);
namespace AdelPos\License\Domain;

/**
 * Motor de fechas del contrato V1.0 (secciones 5.1, 5.2, 5.4 y 5.5).
 *
 * Las fechas se calculan en la zona horaria del cliente y el resultado es siempre un instante UTC.
 * Es un componente puro: no consulta la base de datos ni la hora del sistema. El instante de inicio
 * lo entrega quien lo llama, que lo toma del reloj de la aplicación.
 */
final class CalendarPeriod
{
	private const TIME = '/\A([01]\d|2[0-3]):([0-5]\d):([0-5]\d)\.(\d{6})\z/';

	/**
	 * Día y hora ancla de un instante: su día del mes y su hora local, con microsegundos.
	 * @return array{day:int, time:string}
	 */
	public static function anchor(\DateTimeImmutable $instant, string $zone): array
	{
		$local = $instant->setTimezone(self::zone($zone));
		return ['day' => (int) $local->format('j'), 'time' => $local->format('H:i:s.u')];
	}

	/**
	 * Suma meses de calendario al mes local de $start y devuelve el instante del día y la hora ancla.
	 * Si el día ancla no existe en el mes destino, usa su último día. El ancla no se modifica:
	 * 31 ene → 28 feb → 31 mar → 30 abr.
	 *
	 * Al encadenar periodos, $start es el vencimiento anterior, que salió de este mismo cálculo. Si su
	 * hora ancla no existía por un cambio de horario, el vencimiento es el primer instante después del
	 * salto, y ese instante puede tener ya la fecha local del mes siguiente (en Singapur, el 31 de
	 * diciembre de 1981 a las 23:45 pasó al 1 de enero a las 00:00). En ese caso se cuenta desde el
	 * mes del ancla, para que el periodo siguiente no se salte un mes.
	 */
	public static function addMonths(
		\DateTimeImmutable $start,
		int $months,
		string $zone,
		int $anchorDay,
		string $anchorTime,
	): \DateTimeImmutable {
		if ($months < 0 || $months > 1200) {
			throw new \InvalidArgumentException('Months must be between 0 and 1200.');
		}
		if ($anchorDay < 1 || $anchorDay > 31) {
			throw new \InvalidArgumentException('The anchor day must be between 1 and 31.');
		}
		$timeZone = self::zone($zone);
		$local = $start->setTimezone($timeZone);
		$index = (int) $local->format('Y') * 12 + (int) $local->format('n') - 1;
		if (
			self::anchoredIn($timeZone, $index, $anchorDay, $anchorTime) != $start &&
			self::anchoredIn($timeZone, $index - 1, $anchorDay, $anchorTime) == $start
		) {
			--$index;
		}
		return self::anchoredIn($timeZone, $index + $months, $anchorDay, $anchorTime);
	}

	/**
	 * Renovación de una suscripción (sección 5.3):
	 *
	 *     límite = expires_at + grace_days × 24 h
	 *     si fecha_pago < límite: base = expires_at, conserva el día y la hora ancla
	 *     si no:                  base = fecha_pago, y el ancla pasa a ser la del pago
	 *     nuevo expires_at = base + meses, con la regla del día ancla
	 *
	 * El periodo renovado empieza en la base. En una suscripción, las actualizaciones terminan con él.
	 *
	 * @return array{
	 *     period_starts_at: \DateTimeImmutable,
	 *     expires_at: \DateTimeImmutable,
	 *     updates_until: \DateTimeImmutable,
	 *     anchor_day: int,
	 *     anchor_local_time: string,
	 *     in_time: bool
	 * }
	 */
	public static function renewal(
		\DateTimeImmutable $expiresAt,
		int $graceDays,
		\DateTimeImmutable $paidAt,
		int $months,
		string $zone,
		int $anchorDay,
		string $anchorTime,
	): array {
		if (!in_array($months, LicenseTerms::BILLING_MONTHS, true)) {
			throw new \InvalidArgumentException('Unknown billing period.');
		}
		$utc = new \DateTimeZone('UTC');
		$expiresAt = $expiresAt->setTimezone($utc);
		$paidAt = $paidAt->setTimezone($utc);
		// La tolerancia son días de 24 horas exactas, contados en UTC: un cambio de horario no la alarga.
		$limit = $expiresAt->modify('+' . $graceDays * 24 . ' hours');
		$inTime = $paidAt < $limit;
		$base = $expiresAt;
		if (!$inTime) {
			$base = $paidAt;
			$anchor = self::anchor($paidAt, $zone);
			$anchorDay = $anchor['day'];
			$anchorTime = $anchor['time'];
		}
		$expires = self::addMonths($base, $months, $zone, $anchorDay, $anchorTime);
		return [
			'period_starts_at' => $base,
			'expires_at' => $expires,
			'updates_until' => $expires,
			'anchor_day' => $anchorDay,
			'anchor_local_time' => $anchorTime,
			'in_time' => $inTime,
		];
	}

	/**
	 * Compra de mantenimiento de una perpetua (sección 5.5 y decisión 4 del propietario para la
	 * etapa 3: solo por 12 meses):
	 *
	 *     nuevo updates_until = máximo(fecha_pago, updates_until vigente) + 12 meses
	 *
	 * Si la base es el fin vigente, se conserva su día y su hora ancla; si es la fecha de pago, el
	 * ancla pasa a ser la del pago, igual que en una renovación tardía.
	 *
	 * @return array{
	 *     updates_from: \DateTimeImmutable,
	 *     updates_until: \DateTimeImmutable,
	 *     anchor_day: int,
	 *     anchor_local_time: string,
	 *     from_payment: bool
	 * }
	 */
	public static function maintenance(
		\DateTimeImmutable $updatesUntil,
		\DateTimeImmutable $paidAt,
		string $zone,
		int $anchorDay,
		string $anchorTime,
	): array {
		$utc = new \DateTimeZone('UTC');
		$updatesUntil = $updatesUntil->setTimezone($utc);
		$paidAt = $paidAt->setTimezone($utc);
		$fromPayment = $paidAt > $updatesUntil;
		$base = $updatesUntil;
		if ($fromPayment) {
			$base = $paidAt;
			$anchor = self::anchor($paidAt, $zone);
			$anchorDay = $anchor['day'];
			$anchorTime = $anchor['time'];
		}
		return [
			'updates_from' => $base,
			'updates_until' => self::addMonths($base, LicenseTerms::MAINTENANCE_MONTHS, $zone, $anchorDay, $anchorTime),
			'anchor_day' => $anchorDay,
			'anchor_local_time' => $anchorTime,
			'from_payment' => $fromPayment,
		];
	}

	/** Instante del día y la hora ancla en el mes número $index (año × 12 + mes − 1), en la zona. */
	private static function anchoredIn(
		\DateTimeZone $zone,
		int $index,
		int $anchorDay,
		string $anchorTime,
	): \DateTimeImmutable {
		$year = intdiv($index, 12);
		$month = ($index % 12) + 1;
		$lastDay = (int) (new \DateTimeImmutable(
			sprintf('%04d-%02d-01', $year, $month),
			new \DateTimeZone('UTC'),
		))->format('t');
		return self::resolve($zone, sprintf('%04d-%02d-%02d', $year, $month, min($anchorDay, $lastDay)), $anchorTime);
	}

	/**
	 * El mismo día y la misma hora local, $months meses de calendario antes de $end, en la zona del
	 * cliente. Con las reglas de la sección 5.1: si el día no existe en el mes de destino se usa su
	 * último día, y una hora local que no existe es el primer instante después del salto. Es el inicio
	 * de la ventana de la alerta de transferencias frecuentes (etapa 4): «los 12 meses anteriores».
	 */
	public static function monthsBefore(\DateTimeImmutable $end, int $months, string $zone): \DateTimeImmutable
	{
		if ($months < 0 || $months > 1200) {
			throw new \InvalidArgumentException('Months must be between 0 and 1200.');
		}
		$timeZone = self::zone($zone);
		$local = $end->setTimezone($timeZone);
		$index = (int) $local->format('Y') * 12 + (int) $local->format('n') - 1;
		return self::anchoredIn($timeZone, $index - $months, (int) $local->format('j'), $local->format('H:i:s.u'));
	}

	/**
	 * Cortes mensuales con el día y la hora ancla (contrato §11.5): el primer corte cuya fecha local es
	 * posterior a la fecha local de $instant, y el corte anterior a él (un mes antes, con la regla del día
	 * ancla). Pagar el mismo día de un corte cae en el periodo que empieza ese día: su corte siguiente es el
	 * del mes que viene.
	 *
	 * @return array{next: \DateTimeImmutable, previous: \DateTimeImmutable}
	 */
	public static function cutsAround(
		\DateTimeImmutable $instant,
		string $zone,
		int $anchorDay,
		string $anchorTime,
	): array {
		if ($anchorDay < 1 || $anchorDay > 31) {
			throw new \InvalidArgumentException('The anchor day must be between 1 and 31.');
		}
		$timeZone = self::zone($zone);
		$date = $instant->setTimezone($timeZone)->format('Y-m-d');
		$local = $instant->setTimezone($timeZone);
		// Desde el mes anterior: un corte cuya hora no existe puede caer ya en el mes siguiente.
		$index = (int) $local->format('Y') * 12 + (int) $local->format('n') - 2;
		while (
			self::anchoredIn($timeZone, $index, $anchorDay, $anchorTime)->setTimezone($timeZone)->format('Y-m-d') <=
			$date
		) {
			++$index;
		}
		return [
			'next' => self::anchoredIn($timeZone, $index, $anchorDay, $anchorTime),
			'previous' => self::anchoredIn($timeZone, $index - 1, $anchorDay, $anchorTime),
		];
	}

	/** Días de calendario, en la zona del cliente, de la fecha local de $from a la de $to. */
	public static function calendarDaysBetween(\DateTimeImmutable $from, \DateTimeImmutable $to, string $zone): int
	{
		$timeZone = self::zone($zone);
		$utc = new \DateTimeZone('UTC');
		$start = new \DateTimeImmutable($from->setTimezone($timeZone)->format('Y-m-d'), $utc);
		$end = new \DateTimeImmutable($to->setTimezone($timeZone)->format('Y-m-d'), $utc);
		return intdiv($end->getTimestamp() - $start->getTimestamp(), 86400);
	}

	/** Suma días de calendario a la fecha local de $start, a su misma hora local. */
	public static function addDays(\DateTimeImmutable $start, int $days, string $zone): \DateTimeImmutable
	{
		if ($days < 0 || $days > 36600) {
			throw new \InvalidArgumentException('Days must be between 0 and 36600.');
		}
		$timeZone = self::zone($zone);
		$local = $start->setTimezone($timeZone);
		// La fecha se suma en UTC para que un cambio de horario no altere la cuenta de días.
		$date = (new \DateTimeImmutable($local->format('Y-m-d'), new \DateTimeZone('UTC')))->modify(
			'+' . $days . ' days',
		);
		return self::resolve($timeZone, $date->format('Y-m-d'), $local->format('H:i:s.u'));
	}

	/**
	 * Primer periodo de una licencia (sección 5.2). $start es el momento en que el servidor confirma
	 * la activación en línea, o en que se aprueba la solicitud sin internet.
	 *
	 * @param array{
	 *     license_type: string,
	 *     billing_period?: ?string,
	 *     trial_duration?: ?string,
	 *     updates_months?: int|string|null
	 * } $terms
	 * @return array{
	 *     period_starts_at: \DateTimeImmutable,
	 *     expires_at: ?\DateTimeImmutable,
	 *     updates_until: \DateTimeImmutable,
	 *     anchor_day: int,
	 *     anchor_local_time: string
	 * }
	 */
	public static function firstPeriod(array $terms, \DateTimeImmutable $start, string $zone): array
	{
		$start = $start->setTimezone(new \DateTimeZone('UTC'));
		$anchor = self::anchor($start, $zone);
		$months = fn(int $count): \DateTimeImmutable => self::addMonths(
			$start,
			$count,
			$zone,
			$anchor['day'],
			$anchor['time'],
		);
		$type = $terms['license_type'] ?? '';
		if ($type === 'subscription') {
			$count =
				LicenseTerms::BILLING_MONTHS[$terms['billing_period'] ?? ''] ??
				throw new \InvalidArgumentException('Unknown billing period.');
			$expires = $months($count);
			$updates = $expires;
		} elseif ($type === 'trial') {
			$length =
				LicenseTerms::TRIAL_LENGTHS[$terms['trial_duration'] ?? ''] ??
				throw new \InvalidArgumentException('Unknown trial duration.');
			$expires = isset($length['days'])
				? self::addDays($start, $length['days'], $zone)
				: $months($length['months']);
			$updates = $expires;
		} elseif ($type === 'perpetual') {
			$count = $terms['updates_months'] ?? null;
			if (is_string($count) && ctype_digit($count)) {
				$count = (int) $count;
			}
			if (!in_array($count, LicenseTerms::UPDATES_MONTHS, true)) {
				throw new \InvalidArgumentException('Unknown updates term.');
			}
			$expires = null;
			// Con 0 meses las actualizaciones terminan en la activación misma, sin recalcular la hora local.
			$updates = $count === 0 ? $start : $months($count);
		} else {
			throw new \InvalidArgumentException('Unknown license type.');
		}
		return [
			'period_starts_at' => $start,
			'expires_at' => $expires,
			'updates_until' => $updates,
			'anchor_day' => $anchor['day'],
			'anchor_local_time' => $anchor['time'],
		];
	}

	/**
	 * Instante UTC de una fecha y una hora locales de la zona ($date «2026-11-16», $time
	 * «10:30:00.000000»), con las reglas de la sección 5.1: una hora que se repite es su primera
	 * vez, y una que no existe es el primer instante después del salto.
	 */
	public static function localInstant(string $date, string $time, string $zone): \DateTimeImmutable
	{
		if (
			!preg_match('/\A(\d{4})-(\d{2})-(\d{2})\z/', $date, $parts) ||
			!checkdate((int) $parts[2], (int) $parts[3], (int) $parts[1])
		) {
			throw new \InvalidArgumentException('The date must be a real YYYY-MM-DD date.');
		}
		return self::resolve(self::zone($zone), $date, $time);
	}

	/** Instante como lo firma el servidor: UTC, seis decimales y terminado en Z (sección 3). */
	public static function utc(\DateTimeImmutable $instant): string
	{
		return $instant->setTimezone(new \DateTimeZone('UTC'))->format('Y-m-d\TH:i:s.u\Z');
	}

	/** Instante en UTC para una columna DATETIME(6). */
	public static function sql(\DateTimeImmutable $instant): string
	{
		return $instant->setTimezone(new \DateTimeZone('UTC'))->format('Y-m-d H:i:s.u');
	}

	private static function zone(string $zone): \DateTimeZone
	{
		if (!TimeZones::valid($zone)) {
			throw new \InvalidArgumentException('Unknown time zone.');
		}
		return new \DateTimeZone($zone);
	}

	/**
	 * Instante UTC de una fecha y hora locales (sección 5.1):
	 * - si la hora local se repite por un cambio de horario, el primero de los dos instantes;
	 * - si no existe, el primer instante después del salto.
	 * No depende de cómo PHP ajusta por su cuenta las horas ambiguas o inexistentes.
	 */
	private static function resolve(\DateTimeZone $zone, string $date, string $time): \DateTimeImmutable
	{
		if (!preg_match(self::TIME, $time, $parts)) {
			throw new \InvalidArgumentException('The anchor time must be HH:MM:SS.uuuuuu.');
		}
		// La hora de pared, leída como si fuera UTC: restarle un desfase da el instante candidato.
		$wall = (new \DateTimeImmutable($date . ' ' . substr($time, 0, 8), new \DateTimeZone('UTC')))->getTimestamp();
		$transitions = $zone->getTransitions($wall - 172800, $wall + 172800) ?: [];
		$offsets = array_values(array_unique(array_column($transitions, 'offset')));
		if ($offsets === []) {
			$offsets = [$zone->getOffset(new \DateTimeImmutable('@' . $wall))];
		}
		$instants = [];
		foreach ($offsets as $offset) {
			$instant = $wall - $offset;
			if ($zone->getOffset(new \DateTimeImmutable('@' . $instant)) === $offset) {
				$instants[] = $instant;
			}
		}
		if ($instants !== []) {
			return self::at(min($instants), (int) $parts[4]);
		}
		for ($index = 1; $index < count($transitions); ++$index) {
			$before = $transitions[$index - 1]['offset'];
			$after = $transitions[$index]['offset'];
			$change = $transitions[$index]['ts'];
			if ($after > $before && $wall >= $change + $before && $wall < $change + $after) {
				return self::at($change, 0);
			}
		}
		throw new \LogicException('The local time cannot be resolved.');
	}

	private static function at(int $seconds, int $microseconds): \DateTimeImmutable
	{
		$instant = (new \DateTimeImmutable('@' . $seconds))->setTimezone(new \DateTimeZone('UTC'));
		return $instant->setTime(
			(int) $instant->format('G'),
			(int) $instant->format('i'),
			(int) $instant->format('s'),
			$microseconds,
		);
	}
}
