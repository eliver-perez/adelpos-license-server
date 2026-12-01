<?php
declare(strict_types=1);
namespace AdelPos\License\Domain;

/**
 * ADEL POS Cloud por plan (contrato §11.5): qué condición tiene la licencia después de una operación, con el
 * catálogo vigente en ese momento. Componente puro: no consulta la base de datos ni la hora del sistema.
 *
 * Se decide al activar, renovar, convertir, cambiar de plan, aplicar un cambio programado o propagar el
 * catálogo. Una transferencia, una revocación o un pago de otra cosa no la cambian.
 */
final class CloudEntitlement
{
	/** Las operaciones que deciden la función por plan. */
	public const CAUSES = ['activation', 'renewal', 'conversion', 'plan_change', 'scheduled_change', 'propagation'];

	/**
	 * La condición nueva, o null si la licencia queda sin la función.
	 *
	 * Suscripción o prueba cuyo plan la incluye: por plan, hasta el vencimiento de la licencia y con su tolerancia;
	 * si hay una bajada programada a un plan que no la incluye, solo hasta el instante de la bajada. Un agregado
	 * termina ahí, sin reembolso.
	 *
	 * Si el plan no la incluye:
	 * - el agregado se conserva, sin pasar del vencimiento de la suscripción;
	 * - la que tenía por plan se conserva con el mismo until, sin extenderse nunca (el plan dejó de incluirla, o la
	 *   licencia subió a un plan que no la incluye), hasta que pasa su tolerancia;
	 * - pero termina al aplicarse la bajada programada (la tarea diaria firma la revisión sin la función), al
	 *   convertir una prueba (se aplican las reglas del tipo nuevo) y al cambiar de plan una prueba (sigue a su
	 *   plan).
	 *
	 * Una perpetua nunca la tiene por plan: solo conserva su agregado. Una licencia sin activar no la tiene.
	 *
	 * @param ?array{source: string, until: \DateTimeImmutable, grace_days: int, anchor_day: ?int,
	 *     anchor_local_time: ?string} $state la condición que tenía antes de la operación
	 * @param array{license_type: string, activated: bool, expires_at: ?\DateTimeImmutable, grace_days: int} $license
	 *     la licencia ya con su tipo, su plan y sus fechas después de la operación
	 * @param ?array{effective_at: \DateTimeImmutable, includes_cloud: bool} $pending la bajada programada pendiente
	 * @return ?array{source: string, until: \DateTimeImmutable, grace_days: int, anchor_day: ?int,
	 *     anchor_local_time: ?string}
	 */
	public static function decide(
		?array $state,
		array $license,
		bool $planIncludes,
		?array $pending,
		string $cause,
		\DateTimeImmutable $now,
	): ?array {
		if (!in_array($cause, self::CAUSES, true)) {
			throw new \InvalidArgumentException('Unknown cause.');
		}
		if (!$license['activated']) {
			return null;
		}
		if ($license['license_type'] === 'perpetual') {
			return ($state['source'] ?? null) === 'addon' ? $state : null;
		}
		$expires = $license['expires_at'];
		if ($planIncludes) {
			$until = $expires;
			if ($pending !== null && !$pending['includes_cloud'] && $pending['effective_at'] < $until) {
				$until = $pending['effective_at'];
			}
			return self::state('plan', $until, $license['grace_days']);
		}
		if ($state === null) {
			return null;
		}
		$until = min($state['until'], $expires);
		if ($state['source'] === 'addon') {
			return ['until' => $until] + $state;
		}
		$ends =
			in_array($cause, ['scheduled_change', 'conversion'], true) ||
			($cause === 'plan_change' && $license['license_type'] === 'trial');
		$graceEnd = $until->modify('+' . $state['grace_days'] * 24 . ' hours');
		if ($ends || $now >= $graceEnd) {
			return null;
		}
		return self::state('plan', $until, $license['grace_days']);
	}

	private static function state(string $source, \DateTimeImmutable $until, int $graceDays): array
	{
		return [
			'source' => $source,
			'until' => $until,
			'grace_days' => $graceDays,
			'anchor_day' => null,
			'anchor_local_time' => null,
		];
	}
}
