<?php
declare(strict_types=1);
namespace AdelPos\License\Application;

use AdelPos\License\Domain\{
	CalendarPeriod,
	CloudCharge,
	CloudChargeRefused,
	CloudEntitlement,
	CloudState,
	Input,
	LicenseContent,
	Money,
	Problem,
	Uuid,
};
use AdelPos\License\Infrastructure\{Audit, Clock, Database};

/**
 * ADEL POS Cloud, la función «cloud» de la licencia (contrato §4.1 y §11.5; decisión 2 del propietario para la
 * etapa 6).
 *
 * - Por plan: la deciden las demás operaciones con el catálogo vigente en ese momento (decide()).
 * - Como agregado mensual: se activa o se paga con su cobro calculado (CloudCharge) y se quita con un motivo.
 * - El catálogo tiene un solo precio mensual del agregado, que edita el superadministrador.
 *
 * Cada vez que la función se activa, se renueva, se quita o cambia de origen, se firma una revisión nueva para la
 * activación vigente, en la misma transacción. Su historial queda en license_cloud_events.
 */
final class CloudService
{
	public const ROLES = ['superadmin', 'operator'];

	/** Nombre visible de la función (decisión 2 del propietario). */
	public const NAME = 'ADEL POS Cloud';

	public function __construct(
		private Database $db,
		private Operations $operations,
		private Clock $clock,
		private RevisionPublisher $publisher,
		private Payments $payments,
		private LicenseHistory $history,
		private Audit $audit,
	) {}

	/** Precio mensual del agregado en centavos, o null si el catálogo no lo tiene. */
	public function addonPrice(): ?int
	{
		return Money::fromSql(
			$this->db
				->execute('SELECT cloud_addon_price FROM products WHERE product_id=?', [LicenseContent::PRODUCT_ID])
				->fetchColumn(),
		);
	}

	/**
	 * Cambia el precio mensual del agregado (vacío: sin precio, el monto se escribe a mano). Solo el
	 * superadministrador; queda en la auditoría con el valor anterior y el nuevo.
	 */
	public function setAddonPrice(Actor $actor, string $operationId, array $input): array
	{
		$price = Money::optional($input['cloud_addon_price'] ?? '', 'El precio mensual del agregado');
		$reason = Input::text($input, 'reason', 500, false);
		$version = (int) ($input['version'] ?? 0);
		return $this->operations->run(
			$actor,
			['superadmin'],
			$operationId,
			'catalog.cloud_addon_price',
			[$price, $reason, $version],
			function () use ($actor, $price, $reason, $version): array {
				$product = $this->db->one('SELECT * FROM products WHERE product_id=? FOR UPDATE', [
					LicenseContent::PRODUCT_ID,
				]);
				if ((int) $product['row_version'] !== $version) {
					throw Problem::stale(
						'Otro administrador cambió el catálogo mientras lo editabas.',
						'product',
						LicenseContent::PRODUCT_ID,
						$version,
						(int) $product['row_version'],
					);
				}
				$before = Money::fromSql($product['cloud_addon_price']);
				if ($before === $price) {
					throw new Problem('El precio del agregado no cambió.');
				}
				$this->db->execute(
					'UPDATE products SET cloud_addon_price=?,row_version=row_version+1,updated_at=? WHERE product_id=?',
					[$price === null ? null : Money::toSql($price), $this->clock->sql(), LicenseContent::PRODUCT_ID],
				);
				$this->audit->append(
					$actor->id,
					'catalog.cloud_addon_price_updated',
					'product',
					LicenseContent::PRODUCT_ID,
					[
						'before' => $before === null ? null : Money::toSql($before),
						'after' => $price === null ? null : Money::toSql($price),
						'version' => $version + 1,
					],
					$reason,
				);
				return ['id' => LicenseContent::PRODUCT_ID];
			},
		);
	}

	/**
	 * Decide ADEL POS Cloud por plan después de una operación (CloudEntitlement), con la licencia ya actualizada y
	 * bloqueada por quien llama, y antes de que firme. $before es la licencia antes de la operación, con la
	 * condición que tenía. Si cambia, la guarda y deja su evento. Devuelve si cambió.
	 */
	public function decide(array $before, string $cause, ?Actor $actor): bool
	{
		$license = $this->db->one('SELECT * FROM licenses WHERE license_id=? FOR UPDATE', [$before['license_id']]);
		$includes = (bool) $this->db
			->execute('SELECT includes_cloud FROM plans WHERE plan_id=?', [$license['plan_id']])
			->fetchColumn();
		$pending = $this->db->one(
			"SELECT s.effective_at,p.includes_cloud
				FROM license_scheduled_changes s
				JOIN plans p ON p.plan_id=s.plan_id
				WHERE s.license_id=? AND s.state='pending'",
			[$license['license_id']],
		);
		$state = CloudEntitlement::decide(
			self::state($before),
			[
				'license_type' => $license['license_type'],
				'activated' => $license['period_starts_at'] !== null,
				'expires_at' => self::instant($license['expires_at']),
				'grace_days' => (int) $license['grace_days'],
			],
			$includes,
			$pending === null
				? null
				: [
					'effective_at' => self::instant($pending['effective_at']),
					'includes_cloud' => (bool) $pending['includes_cloud'],
				],
			$cause,
			$this->clock->now(),
		);
		$this->write($license['license_id'], $state);
		if (self::same(self::state($before), $state)) {
			return false;
		}
		$this->event($license['license_id'], $cause, self::state($before), $state, null, $actor, '');
		return true;
	}

	/**
	 * Quita la condición por plan de una licencia que se convierte en perpetua, antes de cambiar su tipo: una
	 * perpetua nunca la tiene por plan, y la base lo exige en el mismo cambio. decide() deja después su evento.
	 */
	public function detachPlanBeforeBecomingPerpetual(array $license): void
	{
		if ($license['cloud_source'] === 'plan') {
			$this->write($license['license_id'], null);
		}
	}

	/** Datos del agregado tal como llegan del formulario: versión, fecha de pago, monto, motivo y referencia. */
	public static function addonInput(array $input): array
	{
		return [
			'version' => (int) ($input['version'] ?? 0),
			'reference' => Input::text($input, 'reference', 190, false),
			'note' => Input::text($input, 'reason', 500, false),
		] + Payments::input($input);
	}

	/** Vista previa de addonPayment(): el cobro sugerido, el corte y la vigencia nueva, sin escribir nada. */
	public function quoteAddon(string $licenseId, array $input): array
	{
		$license =
			$this->db->one('SELECT * FROM licenses WHERE license_id=?', [Uuid::bytes($licenseId)]) ??
			throw new Problem('No se encontró la licencia.', 404);
		return $this->planAddon($license, self::addonInput($input));
	}

	/**
	 * Activa el agregado o registra su pago siguiente (contrato §11.5). El pago entra al registro de pagos de la
	 * licencia con su concepto propio; la licencia guarda la condición nueva y se firma su revisión.
	 */
	public function addonPayment(Actor $actor, string $operationId, string $licenseId, array $input): array
	{
		$request = self::addonInput($input);
		return $this->operations->run(
			$actor,
			self::ROLES,
			$operationId,
			'license.cloud_addon',
			[$licenseId, $request],
			function () use ($actor, $operationId, $licenseId, $request): array {
				$license = $this->lock($licenseId, $request['version']);
				$plan = $this->planAddon($license, $request);
				if ($request['amount'] === null) {
					throw new Problem('Escribe el monto cobrado.');
				}
				$charge = $plan['charge'];
				$paymentId = $this->payments->record($actor, $operationId, $license['license_id'], [
					'concept' => 'cloud_addon',
					'term' => 'cloud_addon',
					'plan_id' => $license['plan_id'],
					'paid_at' => $plan['paid_at'],
					'amount' => $request['amount'],
					'catalog' => $charge['amount'],
					'credit' => 0,
					'reason' => $request['reason'],
					'reference' => $request['reference'],
					'covers' => [$charge['covers_from'], $charge['until']],
				]);
				$state = [
					'source' => 'addon',
					'until' => $charge['until'],
					'grace_days' => CloudCharge::GRACE_DAYS,
					'anchor_day' => $license['license_type'] === 'perpetual' ? $charge['anchor_day'] : null,
					'anchor_local_time' =>
						$license['license_type'] === 'perpetual' ? $charge['anchor_local_time'] : null,
				];
				$before = self::state($license);
				$this->write($license['license_id'], $state);
				$this->event(
					$license['license_id'],
					'addon_payment',
					$before,
					$state,
					$paymentId,
					$actor,
					$request['note'],
				);
				$this->db->execute('UPDATE licenses SET row_version=row_version+1,updated_at=? WHERE license_id=?', [
					$this->clock->sql(),
					$license['license_id'],
				]);
				$signed = $this->publisher->commercialChange($license['license_id'], false);
				$activated = ($before['source'] ?? null) !== 'addon';
				$id = Uuid::text($license['license_id']);
				$this->history->record(
					$id,
					$actor->id,
					$activated ? 'license.cloud_addon_activated' : 'license.cloud_addon_paid',
					$request['note'],
					$request['reference'],
					[
						'kind' => $charge['kind'],
						'paid_at' => CalendarPeriod::utc($plan['paid_at']),
						'covers_from' => CalendarPeriod::utc($charge['covers_from']),
						'until' => CalendarPeriod::utc($charge['until']),
						'prorated' => $charge['prorated'],
						'days_remaining' => $charge['days_remaining'],
						'days_period' => $charge['days_period'],
						'revisions_signed' => $signed,
					],
				);
				return [
					'id' => $id,
					'kind' => $charge['kind'],
					'until' => CalendarPeriod::utc($charge['until']),
					'revisions_signed' => $signed,
				];
			},
		);
	}

	/**
	 * Quita el agregado en este momento, con motivo obligatorio y sin reembolso (contrato §11.5). Firma una revisión
	 * sin la función; la nube puede seguir recibiendo datos hasta el until que ya tenía (§10.1).
	 */
	public function removeAddon(Actor $actor, string $operationId, string $licenseId, array $input): array
	{
		$version = (int) ($input['version'] ?? 0);
		$reason = Input::text($input, 'reason', 500, false);
		if ($reason === '') {
			throw new Problem('Escribe el motivo para quitar el agregado ' . self::NAME . '.');
		}
		return $this->operations->run(
			$actor,
			self::ROLES,
			$operationId,
			'license.cloud_addon_remove',
			[$licenseId, $version, $reason],
			function () use ($actor, $licenseId, $version, $reason): array {
				$license = $this->lock($licenseId, $version);
				if ($license['commercial_status'] !== 'issued') {
					throw new Problem('Una licencia revocada no cambia: conserva lo que tenía al revocarse.');
				}
				if ($license['cloud_source'] !== 'addon') {
					throw new Problem('La licencia no tiene el agregado ' . self::NAME . '.');
				}
				$before = self::state($license);
				$this->write($license['license_id'], null);
				$this->event($license['license_id'], 'addon_removal', $before, null, null, $actor, $reason);
				$this->db->execute('UPDATE licenses SET row_version=row_version+1,updated_at=? WHERE license_id=?', [
					$this->clock->sql(),
					$license['license_id'],
				]);
				$signed = $this->publisher->commercialChange($license['license_id'], false);
				$id = Uuid::text($license['license_id']);
				$this->history->record($id, $actor->id, 'license.cloud_addon_removed', $reason, '', [
					'until' => CalendarPeriod::utc($before['until']),
					'revisions_signed' => $signed,
				]);
				return ['id' => $id, 'revisions_signed' => $signed];
			},
		);
	}

	/**
	 * Lo que haría un pago del agregado: comprueba que se puede vender (contrato §11.5) y calcula el cobro con la
	 * fecha de pago en la zona del cliente.
	 */
	private function planAddon(array $license, array $request): array
	{
		if ($license['commercial_status'] !== 'issued') {
			throw new Problem('Una licencia revocada no puede tener el agregado ' . self::NAME . '.');
		}
		$type = $license['license_type'];
		if ($type === 'trial') {
			throw new Problem(
				'Una prueba nunca tiene el agregado ' . self::NAME . ': la tiene solo si su plan la incluye.',
			);
		}
		if ($license['period_starts_at'] === null) {
			throw new Problem('El agregado ' . self::NAME . ' solo se activa en una licencia ya activada.');
		}
		$includes = (bool) $this->db
			->execute('SELECT includes_cloud FROM plans WHERE plan_id=?', [$license['plan_id']])
			->fetchColumn();
		if ($type === 'subscription' && $includes) {
			throw new Problem('El plan de esta licencia ya incluye ' . self::NAME . ': no se vende como agregado.');
		}
		$zone = $this->zone($license);
		// Mientras conserve la función por plan aunque su plan ya no la incluya, el agregado no se activa ni se
		// cobra (contrato §11.5, C4), cualquiera que sea la fecha de pago escrita.
		$keptUntil = CloudState::keptByPlanUntil($license, $includes);
		if ($keptUntil !== null && $this->clock->now() < $keptUntil) {
			throw new Problem(CloudState::keptByPlanReason($keptUntil, $zone));
		}
		$paidAt = $this->payments->addonPaidAt($request['paid_at'], $zone, $license['license_id']);
		// Pasado ese instante, tampoco con una fecha de pago anterior a él: el agregado empieza después.
		if ($keptUntil !== null && $paidAt < $keptUntil) {
			throw new Problem(CloudState::keptByPlanReason($keptUntil, $zone));
		}
		$addon = null;
		if ($license['cloud_source'] === 'addon') {
			$addon = [
				'until' => self::instant($license['cloud_until']),
				'anchor_day' => $license['cloud_anchor_day'] === null ? null : (int) $license['cloud_anchor_day'],
				'anchor_local_time' => $license['cloud_anchor_local_time'],
			];
		}
		try {
			$charge = CloudCharge::quote(
				[
					'license_type' => $type,
					'expires_at' => self::instant($license['expires_at']),
					'anchor_day' => $license['anchor_day'] === null ? null : (int) $license['anchor_day'],
					'anchor_local_time' => $license['anchor_local_time'],
				],
				$addon,
				$paidAt,
				$this->addonPrice(),
				$zone,
			);
		} catch (CloudChargeRefused) {
			throw new Problem(
				'El corte del agregado pasaría del vencimiento de la licencia. Renueva primero la licencia y después ' .
					'registra el pago del agregado.',
			);
		}
		return [
			'license' => $license,
			'time_zone' => $zone,
			'paid_at' => $paidAt,
			'charge' => $charge,
			'suggested' => $charge['amount'],
			'activation' => $addon === null,
		];
	}

	/** Bloquea la licencia como las demás operaciones comerciales: producto y licencia, con la versión vista. */
	private function lock(string $licenseId, int $version): array
	{
		$bytes = Uuid::bytes($licenseId);
		$this->db->one('SELECT product_id FROM products WHERE product_id=? FOR SHARE', [LicenseContent::PRODUCT_ID]);
		$license =
			$this->db->one('SELECT * FROM licenses WHERE license_id=? FOR UPDATE', [$bytes]) ??
			throw new Problem('No se encontró la licencia.', 404);
		if ((int) $license['row_version'] !== $version) {
			throw Problem::stale(
				'Otro administrador cambió la licencia mientras la editabas.',
				'license',
				$licenseId,
				$version,
				(int) $license['row_version'],
			);
		}
		return $license;
	}

	private function zone(array $license): string
	{
		$zone = $this->db
			->execute('SELECT time_zone FROM customers WHERE id=?', [$license['customer_id']])
			->fetchColumn();
		return is_string($zone) ? $zone : throw new \RuntimeException('License without customer.');
	}

	/** Guarda la condición de la licencia (null: sin la función). */
	private function write(string $licenseId, ?array $state): void
	{
		$this->db->execute(
			'UPDATE licenses
				SET cloud_source=?,cloud_until=?,cloud_grace_days=?,cloud_anchor_day=?,cloud_anchor_local_time=?
				WHERE license_id=?',
			[
				$state['source'] ?? null,
				$state === null ? null : CalendarPeriod::sql($state['until']),
				$state['grace_days'] ?? null,
				$state['anchor_day'] ?? null,
				$state['anchor_local_time'] ?? null,
				$licenseId,
			],
		);
	}

	private function event(
		string $licenseId,
		string $cause,
		?array $before,
		?array $after,
		?string $paymentId,
		?Actor $actor,
		string $reason,
	): void {
		$this->db->execute(
			'INSERT INTO license_cloud_events(event_id,license_id,cause,before_source,before_until,after_source,
					after_until,after_grace_days,payment_id,admin_id,reason,created_at)
				VALUES (?,?,?,?,?,?,?,?,?,?,?,?)',
			[
				Uuid::bytes(Uuid::create()),
				$licenseId,
				$cause,
				$before['source'] ?? null,
				$before === null ? null : CalendarPeriod::sql($before['until']),
				$after['source'] ?? null,
				$after === null ? null : CalendarPeriod::sql($after['until']),
				$after['grace_days'] ?? null,
				$paymentId,
				$actor === null ? null : Uuid::bytes($actor->id),
				$reason,
				$this->clock->sql(),
			],
		);
	}

	/** La condición guardada en una fila de «licenses», o null. */
	private static function state(array $license): ?array
	{
		if ($license['cloud_source'] === null) {
			return null;
		}
		return [
			'source' => $license['cloud_source'],
			'until' => self::instant($license['cloud_until']),
			'grace_days' => (int) $license['cloud_grace_days'],
			'anchor_day' => $license['cloud_anchor_day'] === null ? null : (int) $license['cloud_anchor_day'],
			'anchor_local_time' => $license['cloud_anchor_local_time'],
		];
	}

	private static function same(?array $a, ?array $b): bool
	{
		if ($a === null || $b === null) {
			return $a === $b;
		}
		return $a['source'] === $b['source'] &&
			CalendarPeriod::sql($a['until']) === CalendarPeriod::sql($b['until']) &&
			$a['grace_days'] === $b['grace_days'] &&
			$a['anchor_day'] === $b['anchor_day'] &&
			$a['anchor_local_time'] === $b['anchor_local_time'];
	}

	private static function instant(?string $value): ?\DateTimeImmutable
	{
		return $value === null ? null : new \DateTimeImmutable($value, new \DateTimeZone('UTC'));
	}
}
