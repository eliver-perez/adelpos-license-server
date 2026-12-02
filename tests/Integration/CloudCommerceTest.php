<?php
declare(strict_types=1);
namespace AdelPos\License\Tests\Integration;

use AdelPos\License\Application\Actor;
use AdelPos\License\Domain\{Problem, Uuid};
use AdelPos\License\Http\View;
use AdelPos\License\Tests\{FrozenClock, Installation, MySqlFixture};
use PHPUnit\Framework\TestCase;

/**
 * Reglas comerciales de ADEL POS Cloud (contrato §11.5; etapa 6, Fase 3): catálogo, por plan, agregado mensual,
 * cambios de plan y del catálogo, transferencias, firma y pagos. Las fechas van en America/Monterrey (UTC−6, sin
 * horario de verano): las 10:00 locales son las 16:00 UTC.
 */
final class CloudCommerceTest extends TestCase
{
	private MySqlFixture $fixture;
	private FrozenClock $clock;
	private Actor $actor;
	private string $customer;

	protected function setUp(): void
	{
		if (!getenv('TEST_MYSQL_DSN')) {
			self::markTestSkipped('Requires isolated MySQL 8.');
		}
		$this->clock = new FrozenClock(new \DateTimeImmutable('2026-11-16T16:00:00Z'));
		$this->fixture = new MySqlFixture($this->clock);
		$app = $this->fixture->app;
		$keys = $this->fixture->signingKeys($this->clock);
		$keys->generate('cloud-test', 'license');
		$keys->activate('cloud-test', 'Isolated test setup');
		$this->actor = new Actor(
			$app->auth->bootstrap('cloud@example.test', 'Responsable', 'Fixture-Password-Only-2026!'),
			'superadmin',
		);
		$this->customer = $app->catalog->saveCustomer($this->actor, Uuid::create(), null, [
			'name' => 'Restaurante en la nube',
			'contact_name' => 'Prueba',
			'email' => '',
			'state' => 'active',
		])['id'];
	}

	protected function tearDown(): void
	{
		if (isset($this->fixture)) {
			$this->fixture->destroy();
		}
	}

	private function at(string $instant): void
	{
		$this->clock->instant = new \DateTimeImmutable($instant);
	}

	/** Emite una licencia. $terms: 'perpetual', 'subscription' (mensual), 'annual' o 'trial'. */
	private function issue(string $terms, string $plan = 'elemental', ?string $customer = null): array
	{
		$input =
			$terms === 'annual'
				? [...MySqlFixture::terms('subscription', $plan), 'billing_period' => 'annual']
				: MySqlFixture::terms($terms, $plan);
		return $this->fixture->app->licenses->issue($this->actor, Uuid::create(), [
			'customer_id' => $customer ?? $this->customer,
			'product_id' => 'adel_pos',
			...$input,
		]);
	}

	/** Emite y activa: devuelve el identificador de la licencia y su instalación. */
	private function activated(string $terms, string $plan = 'elemental', ?string $customer = null): array
	{
		$issued = $this->issue($terms, $plan, $customer);
		$installation = new Installation($this->fixture->app);
		$installation->activate($issued['secret']);
		return [$issued['id'], $installation, $issued['secret']];
	}

	private function license(string $id): array
	{
		return $this->fixture->owner->one('SELECT * FROM licenses WHERE license_id=?', [Uuid::bytes($id)]);
	}

	private function version(string $id): int
	{
		return (int) $this->license($id)['row_version'];
	}

	/** La condición guardada: [origen, until en UTC, tolerancia], o null. */
	private function cloud(string $id): ?array
	{
		$row = $this->license($id);
		if ($row['cloud_source'] === null) {
			return null;
		}
		return [$row['cloud_source'], $row['cloud_until'], (int) $row['cloud_grace_days']];
	}

	/** «features» y «feature_terms» de la última revisión firmada. */
	private function signed(string $id): array
	{
		$content = Installation::signed($this->fixture->app, $id);
		return [$content['features'], $content['feature_terms']];
	}

	/** Marca o desmarca «Incluye ADEL POS Cloud» en un plan, con sus demás valores. */
	private function includeCloud(string $planId, bool $includes, string $applyTo = 'new', bool $confirm = true): array
	{
		$plan = $this->fixture->owner->one('SELECT * FROM plans WHERE plan_id=?', [$planId]);
		$form = [
			'display_name' => $plan['display_name'],
			'cash_registers' => (string) $plan['cash_registers'],
			'order_takers' => (string) $plan['order_takers'],
			'kitchen_displays' => (string) $plan['kitchen_displays'],
			'version' => (int) $plan['row_version'],
			'apply_to' => $applyTo,
			'includes_cloud' => $includes ? '1' : '',
			'confirm_cloud_removal' => $confirm ? '1' : '',
		];
		foreach (['monthly', 'quarterly', 'semiannual', 'annual', 'perpetual', 'maintenance'] as $term) {
			$form['price_' . $term] = (string) $plan['price_' . $term];
		}
		return $this->fixture->app->plans->update($this->actor, Uuid::create(), $planId, $form);
	}

	private function setPrice(string $price): void
	{
		$version = (int) $this->fixture->owner
			->execute("SELECT row_version FROM products WHERE product_id='adel_pos'")
			->fetchColumn();
		$this->fixture->app->cloud->setAddonPrice($this->actor, Uuid::create(), [
			'cloud_addon_price' => $price,
			'version' => $version,
		]);
	}

	/** Activa o paga el agregado con la fecha de pago local («2026-12-01T10:00») y el monto. */
	private function pay(string $id, string $paidAt, ?string $amount, string $reason = ''): array
	{
		return $this->fixture->app->cloud->addonPayment($this->actor, Uuid::create(), $id, [
			'version' => $this->version($id),
			'paid_at' => $paidAt,
			'amount' => $amount ?? '',
			'amount_reason' => $reason,
		]);
	}

	private function quote(string $id, string $paidAt): array
	{
		return $this->fixture->app->cloud->quoteAddon($id, ['paid_at' => $paidAt]);
	}

	private function problem(callable $operation): string
	{
		try {
			$operation();
		} catch (Problem $problem) {
			return $problem->getMessage();
		}
		self::fail('The operation was accepted.');
	}

	private function events(string $id): array
	{
		return array_map(
			fn(array $row): array => [$row['cause'], $row['before_source'], $row['after_source']],
			$this->fixture->owner->all(
				'SELECT cause,before_source,after_source FROM license_cloud_events WHERE license_id=? ORDER BY created_at',
				[Uuid::bytes($id)],
			),
		);
	}

	public function testTheCatalogStartsWithoutCloudAndOnlyTheSuperadministratorConfiguresIt(): void
	{
		$app = $this->fixture->app;
		// Decisión 2 del propietario: ningún plan la incluye y el precio del agregado queda vacío.
		self::assertSame(
			[0, 0, 0],
			array_column(
				$this->fixture->owner->all('SELECT includes_cloud FROM plans ORDER BY plan_id'),
				'includes_cloud',
			),
		);
		self::assertNull($app->cloud->addonPrice());
		$operator = new Actor(
			$app->admins->create($this->actor, Uuid::create(), [
				'login' => 'op@example.test',
				'name' => 'Operador',
				'role' => 'operator',
				'new_password' => 'Fixture-Password-Only-2026!',
			])['id'],
			'operator',
		);
		$message = $this->problem(
			fn() => $app->cloud->setAddonPrice($operator, Uuid::create(), [
				'cloud_addon_price' => '300',
				'version' => 1,
			]),
		);
		self::assertStringContainsString('permiso', $message);
		// El superadministrador lo fija y queda en la auditoría con el valor anterior y el nuevo.
		$this->setPrice('300');
		self::assertSame(30000, $app->cloud->addonPrice());
		$event = $this->fixture->owner->one(
			"SELECT payload_json FROM audit_events WHERE operation='catalog.cloud_addon_price_updated'",
		);
		$metadata = json_decode($event['payload_json'], true)['metadata'];
		self::assertSame([null, '300.00'], [$metadata['before'], $metadata['after']]);
		// Un formulario con la versión vieja choca con el cambio.
		self::assertSame(
			409,
			(function () use ($app): int {
				try {
					$app->cloud->setAddonPrice($this->actor, Uuid::create(), [
						'cloud_addon_price' => '350',
						'version' => 1,
					]);
				} catch (Problem $problem) {
					return $problem->status;
				}
				return 0;
			})(),
		);
		// «Incluye ADEL POS Cloud» en un plan queda en la auditoría del plan.
		$this->includeCloud('elemental', true);
		$plan = $this->fixture->owner->one(
			"SELECT payload_json FROM audit_events WHERE operation='plan.updated' ORDER BY sequence DESC LIMIT 1",
		);
		self::assertStringContainsString('"includes_cloud":{"before":0,"after":1}', $plan['payload_json']);
	}

	public function testByPlanOnlyInSubscriptionsAndTrialsDecidedWhenTheyActivate(): void
	{
		$issuedBefore = $this->issue('subscription');
		$this->includeCloud('elemental', true);
		[$subscription] = $this->activated('subscription');
		[$trial] = $this->activated('trial');
		[$perpetual] = $this->activated('perpetual');
		$license = $this->license($subscription);
		self::assertSame(['plan', $license['expires_at'], 5], $this->cloud($subscription));
		self::assertSame(
			[
				['cloud' => true],
				['cloud' => ['source' => 'plan', 'until' => '2026-12-16T16:00:00.000000Z', 'grace_days' => 5]],
			],
			$this->signed($subscription),
		);
		// Una prueba, hasta su fin y sin tolerancia; una perpetua nunca por plan.
		self::assertSame(['plan', $this->license($trial)['expires_at'], 0], $this->cloud($trial));
		self::assertNull($this->cloud($perpetual));
		self::assertSame([[], []], $this->signed($perpetual));
		// Emitida antes de marcar el plan y activada después: se decide al activar.
		self::assertNull($this->cloud($issuedBefore['id']));
		(new Installation($this->fixture->app))->activate($issuedBefore['secret']);
		self::assertSame('plan', $this->cloud($issuedBefore['id'])[0]);
		self::assertSame([['activation', null, 'plan']], $this->events($subscription));
	}

	public function testMarkingAPlanReachesTheExistingOnlyIfChosenOrAtTheirRenewal(): void
	{
		[$renewed] = $this->activated('subscription');
		[$propagated, $installation] = $this->activated('subscription');
		[$perpetual] = $this->activated('perpetual');
		// «Solo licencias nuevas»: ninguna existente cambia ni se firma.
		$this->includeCloud('elemental', true);
		self::assertNull($this->cloud($renewed));
		self::assertSame(1, Installation::revisions($this->fixture->app, $renewed));
		// Al renovar, se decide con el catálogo vigente.
		$this->at('2026-12-10T16:00:00Z');
		$this->fixture->app->commercial->renew($this->actor, Uuid::create(), $renewed, [
			'version' => $this->version($renewed),
			'amount' => '0',
			'amount_reason' => '',
		]);
		self::assertSame(['plan', '2027-01-16 16:00:00.000000', 5], $this->cloud($renewed));
		self::assertSame(['cloud' => true], $this->signed($renewed)[0]);
		// «También las existentes»: la reciben ahora, con una revisión firmada; la perpetua no cambia.
		$this->includeCloud('elemental', false);
		$this->includeCloud('elemental', true, 'existing');
		self::assertSame('plan', $this->cloud($propagated)[0]);
		self::assertSame(['cloud' => true], $installation->refresh()['features']);
		self::assertNull($this->cloud($perpetual));
		self::assertSame(1, Installation::revisions($this->fixture->app, $perpetual));
	}

	public function testTheAddonIsSoldOnlyWhereTheContractAllowsIt(): void
	{
		$this->setPrice('300');
		$this->includeCloud('premium', true);
		[$trial] = $this->activated('trial', 'basico');
		$unactivated = $this->issue('subscription', 'basico')['id'];
		[$included] = $this->activated('subscription', 'premium');
		[$revoked] = $this->activated('subscription', 'basico');
		$this->fixture->app->licenses->change($this->actor, Uuid::create(), $revoked, 'revoke', [
			'version' => $this->version($revoked),
			'reason' => 'Fin del contrato',
		]);
		self::assertStringContainsString(
			'Una prueba nunca tiene el agregado',
			$this->problem(fn() => $this->pay($trial, '', '300')),
		);
		self::assertStringContainsString('ya activada', $this->problem(fn() => $this->pay($unactivated, '', '300')));
		self::assertStringContainsString('ya incluye', $this->problem(fn() => $this->pay($included, '', '300')));
		self::assertStringContainsString('revocada', $this->problem(fn() => $this->pay($revoked, '', '300')));
		// Una perpetua cuyo plan la incluye sí la compra como agregado: nunca la tiene por plan.
		[$perpetual] = $this->activated('perpetual', 'premium');
		$this->pay($perpetual, '', '300');
		self::assertSame('addon', $this->cloud($perpetual)[0]);
		// Monto obligatorio; distinto del sugerido, con motivo.
		[$subscription] = $this->activated('annual', 'basico');
		self::assertSame('Escribe el monto cobrado.', $this->problem(fn() => $this->pay($subscription, '', null)));
		self::assertStringContainsString(
			'Escribe el motivo',
			$this->problem(fn() => $this->pay($subscription, '', '1')),
		);
		$this->pay($subscription, '', '1', 'Promoción de lanzamiento');
		self::assertSame(
			0,
			(int) $this->fixture->owner
				->execute("SELECT COUNT(*) FROM license_payments WHERE concept='cloud_addon' AND amount<0")
				->fetchColumn(),
		);
	}

	public function testInASubscriptionTheFirstPaymentIsProratedToTheNextCutAndThenMonthly(): void
	{
		// Anual activada el 16 de noviembre a las 10:00: los cortes del agregado son el 16 de cada mes a las 10:00.
		$this->setPrice('300');
		[$id, $installation] = $this->activated('annual', 'basico');
		$this->at('2026-12-01T18:00:00Z');
		$quote = $this->quote($id, '2026-12-01T10:00');
		self::assertSame(
			[15, 30, 15000],
			[$quote['charge']['days_remaining'], $quote['charge']['days_period'], $quote['suggested']],
		);
		$this->pay($id, '2026-12-01T10:00', '150');
		self::assertSame(['addon', '2026-12-16 16:00:00.000000', 5], $this->cloud($id));
		self::assertSame(
			['cloud' => ['source' => 'addon', 'until' => '2026-12-16T16:00:00.000000Z', 'grace_days' => 5]],
			$installation->refresh()['feature_terms'],
		);
		$payment = $this->fixture->owner->one("SELECT * FROM license_payments WHERE concept='cloud_addon'");
		self::assertSame(
			['cloud_addon', '150.00', '150.00', '2026-12-01 16:00:00.000000', '2026-12-16 16:00:00.000000'],
			[
				$payment['term'],
				$payment['amount'],
				$payment['suggested_amount'],
				$payment['covers_from'],
				$payment['covers_until'],
			],
		);
		// Dentro de la tolerancia (until + 5 días): un mes más, al precio completo.
		$this->at('2026-12-20T18:00:00Z');
		$this->pay($id, '2026-12-20T10:00', '300');
		self::assertSame(['addon', '2027-01-16 16:00:00.000000', 5], $this->cloud($id));
		// Fuera de la tolerancia: proporcional otra vez, hasta el corte siguiente de la licencia.
		$this->at('2027-01-25T18:00:00Z');
		$late = $this->quote($id, '2027-01-25T10:00');
		self::assertSame(
			['late', 22, 31, 21290],
			[
				$late['charge']['kind'],
				$late['charge']['days_remaining'],
				$late['charge']['days_period'],
				$late['suggested'],
			],
		);
		$this->pay($id, '2027-01-25T10:00', '212.90');
		self::assertSame(['addon', '2027-02-16 16:00:00.000000', 5], $this->cloud($id));
		// La fecha de pago no puede ser futura ni anterior al último pago.
		self::assertStringContainsString(
			'posterior a este momento',
			$this->problem(fn() => $this->pay($id, '2027-01-26T10:00', '300')),
		);
		self::assertStringContainsString(
			'anterior al último pago',
			$this->problem(fn() => $this->pay($id, '2027-01-24T10:00', '300')),
		);
		self::assertSame(
			[
				['addon_payment', null, 'addon'],
				['addon_payment', 'addon', 'addon'],
				['addon_payment', 'addon', 'addon'],
			],
			$this->events($id),
		);
		self::assertSame(4, Installation::revisions($this->fixture->app, $id));
	}

	public function testInASubscriptionTheCutNeverPassesTheExpiryOfTheLicense(): void
	{
		// Mensual: vence el 16 de diciembre a las 10:00.
		[$id] = $this->activated('subscription', 'basico');
		$this->at('2026-12-01T18:00:00Z');
		// Hasta el vencimiento, sí (sin precio en el catálogo: el monto se escribe a mano y no lleva motivo).
		$this->pay($id, '2026-12-01T10:00', '120');
		self::assertSame(['addon', '2026-12-16 16:00:00.000000', 5], $this->cloud($id));
		// El mes siguiente pasaría del vencimiento: no se registra y se pide renovar primero.
		$this->at('2026-12-10T18:00:00Z');
		self::assertStringContainsString(
			'Renueva primero la licencia',
			$this->problem(fn() => $this->pay($id, '2026-12-10T10:00', '300')),
		);
		self::assertSame(
			1,
			(int) $this->fixture->owner
				->execute("SELECT COUNT(*) FROM license_payments WHERE concept='cloud_addon'")
				->fetchColumn(),
		);
		// Renovada la licencia (el plan no la incluye: el agregado se conserva igual), ya se puede.
		$this->fixture->app->commercial->renew($this->actor, Uuid::create(), $id, [
			'version' => $this->version($id),
			'amount' => '0',
		]);
		self::assertSame(['addon', '2026-12-16 16:00:00.000000', 5], $this->cloud($id));
		$this->at('2026-12-10T19:00:00Z');
		$this->pay($id, '', '300');
		self::assertSame(['addon', '2027-01-16 16:00:00.000000', 5], $this->cloud($id));
	}

	public function testInAPerpetualTheFirstPaymentAnchorsTheCuts(): void
	{
		$this->setPrice('300');
		[$id] = $this->activated('perpetual', 'basico');
		$this->at('2026-11-20T21:30:00Z');
		$this->pay($id, '2026-11-20T15:30', '300');
		$row = $this->license($id);
		self::assertSame(
			['addon', '2026-12-20 21:30:00.000000', 20, '15:30:00.000000'],
			[
				$row['cloud_source'],
				$row['cloud_until'],
				(int) $row['cloud_anchor_day'],
				$row['cloud_anchor_local_time'],
			],
		);
		// En tiempo: un mes más desde el corte, con la misma ancla.
		$this->at('2026-12-22T18:00:00Z');
		$this->pay($id, '2026-12-22T12:00', '300');
		self::assertSame(['addon', '2027-01-20 21:30:00.000000', 5], $this->cloud($id));
		// Fuera de tolerancia: ancla nueva en el pago.
		$this->at('2027-02-10T18:00:00Z');
		$this->pay($id, '2027-02-10T12:00', '300');
		$row = $this->license($id);
		self::assertSame(
			['2027-03-10 18:00:00.000000', 10, '12:00:00.000000'],
			[$row['cloud_until'], (int) $row['cloud_anchor_day'], $row['cloud_anchor_local_time']],
		);
	}

	public function testMovingToAPlanThatIncludesItEndsTheAddonWithoutRefund(): void
	{
		$this->includeCloud('premium', true);
		[$upgraded] = $this->activated('subscription', 'basico');
		[$propagated] = $this->activated('subscription', 'elemental');
		$this->at('2026-11-20T18:00:00Z');
		$this->pay($upgraded, '2026-11-20T10:00', '100');
		$this->pay($propagated, '2026-11-20T10:00', '100');
		$this->at('2026-11-21T18:00:00Z');
		// Subida a un plan que la incluye: pasa a «plan», con el vencimiento nuevo de la licencia.
		$this->fixture->app->commercial->changePlan($this->actor, Uuid::create(), $upgraded, [
			'version' => $this->version($upgraded),
			'plan_id' => 'premium',
			'amount' => '0',
		]);
		self::assertSame(['plan', $this->license($upgraded)['expires_at'], 5], $this->cloud($upgraded));
		self::assertSame(['addon_payment', null, 'addon'], $this->events($upgraded)[0]);
		self::assertSame(['plan_change', 'addon', 'plan'], $this->events($upgraded)[1]);
		// La propagación de un plan que ahora la incluye, igual.
		$this->includeCloud('elemental', true, 'existing');
		self::assertSame(['propagation', 'addon', 'plan'], $this->events($propagated)[1]);
		// Sin reembolsos: los únicos pagos del agregado son los dos cobros.
		self::assertSame(
			['100.00', '100.00'],
			array_column(
				$this->fixture->owner->all(
					"SELECT amount FROM license_payments WHERE concept='cloud_addon' ORDER BY amount",
				),
				'amount',
			),
		);
	}

	public function testAScheduledDowngradeKeepsItUntilItsInstantAndTheDailyTaskSignsWithoutIt(): void
	{
		$this->includeCloud('premium', true);
		[$id, $installation] = $this->activated('subscription', 'premium');
		$expires = $this->license($id)['expires_at'];
		// Bajada a un plan que no la incluye: se programa para el vencimiento; la función se conserva hasta ahí.
		$this->fixture->app->commercial->changePlan($this->actor, Uuid::create(), $id, [
			'version' => $this->version($id),
			'plan_id' => 'basico',
		]);
		self::assertSame(['plan', $expires, 5], $this->cloud($id));
		// Una renovación anticipada no la extiende más allá del instante de la bajada.
		$this->at('2026-12-01T16:00:00Z');
		$this->fixture->app->commercial->renew($this->actor, Uuid::create(), $id, [
			'version' => $this->version($id),
			'amount' => '0',
		]);
		self::assertSame(['plan', $expires, 5], $this->cloud($id));
		// Llega el instante: la tarea diaria aplica la bajada y firma la revisión sin la función.
		$this->at('2026-12-16T16:00:00Z');
		$this->fixture->app->scheduledChanges->applyAllDue();
		self::assertNull($this->cloud($id));
		self::assertSame([[], []], [$installation->refresh()['features'], $installation->refresh()['feature_terms']]);
		self::assertSame(['scheduled_change', 'plan', null], array_slice($this->events($id), -1)[0]);
		// Después, solo como agregado, con cobro proporcional.
		$this->at('2026-12-20T16:00:00Z');
		self::assertTrue($this->quote($id, '')['charge']['prorated']);
	}

	public function testRemovingItFromAPlanKeepsItUntilThePaidExpiryAndWarnsTheCustomer(): void
	{
		$this->includeCloud('elemental', true);
		[$subscription] = $this->activated('subscription');
		[$trial] = $this->activated('trial');
		$other = $this->fixture->app->catalog->saveCustomer($this->actor, Uuid::create(), null, [
			'name' => 'Otro restaurante',
			'contact_name' => 'Prueba',
			'email' => '',
			'state' => 'active',
		])['id'];
		[$third] = $this->activated('subscription', 'elemental', $other);
		$expires = $this->license($subscription)['expires_at'];
		$revisions = Installation::revisions($this->fixture->app, $subscription);
		// Sin confirmar, no se guarda: dice cuántas licencias quedan afectadas.
		self::assertStringContainsString(
			'3 licencias',
			$this->problem(fn() => $this->includeCloud('elemental', false, 'new', false)),
		);
		// Confirmado: nada cambia en este momento, y queda una alerta por licencia para avisar al cliente.
		self::assertSame(3, $this->includeCloud('elemental', false)['cloud_alerts']);
		self::assertSame(['plan', $expires, 5], $this->cloud($subscription));
		self::assertSame($revisions, Installation::revisions($this->fixture->app, $subscription));
		self::assertSame(
			3,
			(int) $this->fixture->owner
				->execute(
					"SELECT COUNT(*) FROM license_alerts WHERE alert_type='cloud_plan_removed' AND reviewed_at IS NULL",
				)
				->fetchColumn(),
		);
		// Una renovación anticipada la firma con el mismo until: nunca la extiende.
		$this->at('2026-12-01T16:00:00Z');
		$this->fixture->app->commercial->renew($this->actor, Uuid::create(), $subscription, [
			'version' => $this->version($subscription),
			'amount' => '0',
		]);
		self::assertSame(['plan', $expires, 5], $this->cloud($subscription));
		self::assertSame(
			['source' => 'plan', 'until' => '2026-12-16T16:00:00.000000Z', 'grace_days' => 5],
			$this->signed($subscription)[1]['cloud'],
		);
		// La prueba la conserva hasta su fin.
		self::assertSame(['plan', $this->license($trial)['expires_at'], 0], $this->cloud($trial));
		// Pasada su tolerancia, la renovación siguiente ya no la firma.
		$this->at('2027-01-10T16:00:00Z');
		$this->fixture->app->commercial->renew($this->actor, Uuid::create(), $subscription, [
			'version' => $this->version($subscription),
			'amount' => '0',
		]);
		self::assertNull($this->cloud($subscription));
		self::assertSame([[], []], $this->signed($subscription));
		self::assertNotNull($this->cloud($third));
	}

	public function testWhileTheLicenseKeepsItByPlanTheAddonIsNeitherActivatedNorCharged(): void
	{
		// Contrato §11.5, C4 (etapa 7). Mensual del plan elemental, activada el 16 de noviembre a las 10:00: por plan
		// hasta el 16 de diciembre a las 10:00. Después el plan deja de incluirla.
		$this->setPrice('300');
		$this->includeCloud('elemental', true);
		[$kept] = $this->activated('subscription');
		[$never] = $this->activated('subscription', 'basico');
		$this->includeCloud('elemental', false);
		self::assertSame(['plan', '2026-12-16 16:00:00.000000', 5], $this->cloud($kept));
		$reason =
			'Incluida en el plan hasta el 16/12/2026 · 10:00 America/Monterrey; el agregado se puede activar después.';
		// Antes de su until no se activa ni se cobra, ni en la vista previa, con ninguna fecha de pago escrita.
		$this->at('2026-12-01T18:00:00Z');
		self::assertSame($reason, $this->problem(fn() => $this->quote($kept, '')));
		self::assertSame($reason, $this->problem(fn() => $this->quote($kept, '2026-12-05T10:00')));
		self::assertSame($reason, $this->problem(fn() => $this->pay($kept, '', '300')));
		self::assertSame(['plan', '2026-12-16 16:00:00.000000', 5], $this->cloud($kept));
		// El panel no muestra las acciones del agregado y dice por qué, con el mismo motivo.
		$section = $this->cloudSection($kept);
		self::assertStringContainsString('data-testid="cloud-why-not">' . $reason . '</p>', $section);
		self::assertStringNotContainsString('>Activar agregado</a>', $section);
		// Una licencia cuyo plan nunca la incluyó, igual que antes.
		self::assertSame('first', $this->quote($never, '')['charge']['kind']);
		self::assertStringContainsString('>Activar agregado</a>', $this->cloudSection($never));
		// Renovada por adelantado, la licencia sigue hasta el 16 de enero; la función por plan no se extiende.
		$this->fixture->app->commercial->renew($this->actor, Uuid::create(), $kept, [
			'version' => $this->version($kept),
			'amount' => '0',
		]);
		self::assertSame(['plan', '2026-12-16 16:00:00.000000', 5], $this->cloud($kept));
		// Pasado su until, aunque siga en su tolerancia: no con una fecha de pago anterior a él.
		$this->at('2026-12-17T18:00:00Z');
		self::assertSame($reason, $this->problem(fn() => $this->quote($kept, '2026-12-16T09:59')));
		$section = $this->cloudSection($kept);
		self::assertStringContainsString('>Activar agregado</a>', $section);
		self::assertStringNotContainsString('el agregado se puede activar después', $section);
		// Desde él, con las reglas normales: primer pago proporcional hasta el corte siguiente de la licencia.
		$atUntil = $this->quote($kept, '2026-12-16T10:00');
		self::assertSame(
			['first', 31, 31, 30000],
			[
				$atUntil['charge']['kind'],
				$atUntil['charge']['days_remaining'],
				$atUntil['charge']['days_period'],
				$atUntil['suggested'],
			],
		);
		$quote = $this->quote($kept, '2026-12-17T10:00');
		self::assertSame(
			['first', 30, 31, 29032],
			[
				$quote['charge']['kind'],
				$quote['charge']['days_remaining'],
				$quote['charge']['days_period'],
				$quote['suggested'],
			],
		);
		$this->pay($kept, '2026-12-17T10:00', '290.32');
		self::assertSame(['addon', '2027-01-16 16:00:00.000000', 5], $this->cloud($kept));
		self::assertSame(['addon_payment', 'plan', 'addon'], array_slice($this->events($kept), -1)[0]);
	}

	public function testTheAddonPaymentDateIsLimitedByTheActivationAndTheAddonPaymentsOnly(): void
	{
		// Contrato §11.5, C5 (etapa 7). Anual del plan básico, emitida el 16 de noviembre y activada el 20 a las
		// 10:00: los cortes del agregado son el 20 de cada mes a las 10:00.
		$this->setPrice('300');
		$issued = $this->issue('annual', 'basico');
		$this->at('2026-11-20T16:00:00Z');
		(new Installation($this->fixture->app))->activate($issued['secret']);
		$id = $issued['id'];
		$this->at('2026-12-01T18:00:00Z');
		// No antes de la activación, aunque sea después del pago del alta; desde ella, sí.
		self::assertStringContainsString(
			'anterior a la activación de la licencia (20/11/2026 · 10:00 America/Monterrey)',
			$this->problem(fn() => $this->quote($id, '2026-11-18T10:00')),
		);
		self::assertSame([30, 30], $this->days($this->quote($id, '2026-11-20T10:00')));
		// Hoy se renueva la licencia; un pago del agregado con fecha de ayer se registra igual: los pagos de la
		// licencia no la limitan.
		$this->fixture->app->commercial->renew($this->actor, Uuid::create(), $id, [
			'version' => $this->version($id),
			'amount' => '0',
		]);
		self::assertSame([20, 30], $this->days($this->quote($id, '2026-11-30T10:00')));
		$this->pay($id, '2026-11-30T10:00', '200');
		self::assertSame(['addon', '2026-12-20 16:00:00.000000', 5], $this->cloud($id));
		// No antes del último pago del agregado; en el mismo instante, sí (es el pago siguiente).
		self::assertStringContainsString(
			'anterior al último pago del agregado ADEL POS Cloud de esta licencia (30/11/2026 · 10:00 America/Monterrey)',
			$this->problem(fn() => $this->quote($id, '2026-11-29T10:00')),
		);
		self::assertSame('next', $this->quote($id, '2026-11-30T10:00')['charge']['kind']);
	}

	public function testAfterATransferTheAddonDateIsStillLimitedByTheFirstActivation(): void
	{
		// Las fechas son de la licencia, no de la activación (contrato §5.2): una perpetua activada el 16 de
		// noviembre y transferida el 25 puede registrar un primer pago del agregado del 20.
		$this->setPrice('300');
		[$id, , $secret] = $this->activated('perpetual', 'basico');
		$this->at('2026-11-25T16:00:00Z');
		(new Installation($this->fixture->app))->transfer($secret);
		$this->at('2026-12-01T18:00:00Z');
		self::assertSame('first', $this->quote($id, '2026-11-20T10:00')['charge']['kind']);
		self::assertStringContainsString(
			'anterior a la activación de la licencia (16/11/2026 · 10:00 America/Monterrey)',
			$this->problem(fn() => $this->quote($id, '2026-11-16T09:59')),
		);
	}

	public function testAddonPaymentsLimitTheDateOfThePaymentsOfTheLicense(): void
	{
		// Contrato §5.3 y C7 (etapa 7): al revés sí. Una renovación no puede quedar antes de un pago del agregado,
		// que se calculó con el día de corte vigente.
		$this->setPrice('300');
		[$id] = $this->activated('annual', 'basico');
		$this->at('2026-12-01T18:00:00Z');
		$this->fixture->app->commercial->renew($this->actor, Uuid::create(), $id, [
			'version' => $this->version($id),
			'amount' => '0',
		]);
		$this->at('2026-12-01T19:00:00Z');
		$this->pay($id, '2026-12-01T12:30', '150');
		self::assertStringContainsString(
			'anterior al último pago registrado de esta licencia (01/12/2026 · 12:30 America/Monterrey)',
			$this->problem(
				fn() => $this->fixture->app->commercial->renew($this->actor, Uuid::create(), $id, [
					'version' => $this->version($id),
					'amount' => '0',
					'paid_at' => '2026-12-01T12:15',
				]),
			),
		);
	}

	/** La sección «ADEL POS Cloud» del detalle de la licencia, como la dibuja el panel en este momento. */
	private function cloudSection(string $id): string
	{
		$app = $this->fixture->app;
		ob_start();
		(new View())->render('license-detail', [
			'title' => 'ADEL POS Cloud',
			'license' => $app->read->license($id, 1, 'cloud'),
			'section' => 'cloud',
			'capabilities' => [],
			'actor' => $this->actor,
			'csrf' => 'csrf',
			'path' => '/admin/licenses/' . $id,
			'now' => $this->clock->now(),
			'alerts' => $app->read->alertSummary(),
			'pendingOffline' => 0,
		]);
		return (string) ob_get_clean();
	}

	/** Días restantes y días del periodo de un cobro calculado. */
	private function days(array $quote): array
	{
		return [$quote['charge']['days_remaining'], $quote['charge']['days_period']];
	}

	public function testRemovingTheAddonIsImmediateWithAReasonAndWithoutRefund(): void
	{
		[$id, $installation] = $this->activated('perpetual', 'basico');
		$this->pay($id, '', '300');
		self::assertStringContainsString(
			'motivo',
			$this->problem(
				fn() => $this->fixture->app->cloud->removeAddon($this->actor, Uuid::create(), $id, [
					'version' => $this->version($id),
					'reason' => '',
				]),
			),
		);
		$this->fixture->app->cloud->removeAddon($this->actor, Uuid::create(), $id, [
			'version' => $this->version($id),
			'reason' => 'El cliente ya no la usa',
		]);
		self::assertNull($this->cloud($id));
		self::assertSame([], $installation->refresh()['features']);
		$event = $this->fixture->owner->one("SELECT * FROM license_cloud_events WHERE cause='addon_removal'");
		self::assertSame(
			['addon', null, 'El cliente ya no la usa'],
			[$event['before_source'], $event['after_source'], $event['reason']],
		);
		self::assertNotNull($event['admin_id']);
		self::assertSame(
			1,
			(int) $this->fixture->owner
				->execute("SELECT COUNT(*) FROM license_payments WHERE concept='cloud_addon'")
				->fetchColumn(),
		);
		self::assertSame(
			1,
			(int) $this->fixture->owner
				->execute("SELECT COUNT(*) FROM audit_events WHERE operation='license.cloud_addon_removed'")
				->fetchColumn(),
		);
		// Sin agregado, no hay nada que quitar.
		self::assertStringContainsString(
			'no tiene el agregado',
			$this->problem(
				fn() => $this->fixture->app->cloud->removeAddon($this->actor, Uuid::create(), $id, [
					'version' => $this->version($id),
					'reason' => 'Otra vez',
				]),
			),
		);
	}

	public function testATransferKeepsTheFunctionAndItsTerms(): void
	{
		$this->includeCloud('elemental', true);
		[$id, $old, $secret] = $this->activated('subscription');
		$before = $this->signed($id);
		$moved = (new Installation($this->fixture->app))->transfer($secret);
		self::assertSame(200, $moved['status']);
		self::assertSame($before, [$moved['content']['features'], $moved['content']['feature_terms']]);
		// La revisión de cierre de la computadora anterior también las conserva.
		$closing = $old->refresh();
		self::assertSame(['revoked', $before[1]], [$closing['license_status'], $closing['feature_terms']]);
	}

	public function testConvertingATrialAppliesTheRulesOfTheNewType(): void
	{
		$this->includeCloud('elemental', true);
		[$toSubscription] = $this->activated('trial');
		[$toPerpetual] = $this->activated('trial');
		[$toOtherPlan] = $this->activated('trial');
		$convert = fn(string $id, array $terms) => $this->fixture->app->commercial->convert(
			$this->actor,
			Uuid::create(),
			$id,
			['version' => $this->version($id), 'amount' => '0'] + $terms,
		);
		$this->at('2026-11-20T16:00:00Z');
		$convert($toSubscription, [
			'license_type' => 'subscription',
			'billing_period' => 'monthly',
			'plan_id' => 'elemental',
		]);
		self::assertSame(['plan', '2026-12-20 16:00:00.000000', 5], $this->cloud($toSubscription));
		$convert($toPerpetual, ['license_type' => 'perpetual', 'plan_id' => 'elemental']);
		self::assertNull($this->cloud($toPerpetual));
		self::assertSame([[], []], $this->signed($toPerpetual));
		$convert($toOtherPlan, [
			'license_type' => 'subscription',
			'billing_period' => 'monthly',
			'plan_id' => 'basico',
		]);
		self::assertNull($this->cloud($toOtherPlan));
		self::assertSame(['conversion', 'plan', null], array_slice($this->events($toPerpetual), -1)[0]);
	}

	public function testATrialFollowsItsPlanWhenItChangesPlan(): void
	{
		$this->includeCloud('elemental', true);
		[$id] = $this->activated('trial');
		$this->fixture->app->commercial->changePlan($this->actor, Uuid::create(), $id, [
			'version' => $this->version($id),
			'plan_id' => 'basico',
		]);
		self::assertNull($this->cloud($id));
		$this->fixture->app->commercial->changePlan($this->actor, Uuid::create(), $id, [
			'version' => $this->version($id),
			'plan_id' => 'elemental',
		]);
		self::assertSame('plan', $this->cloud($id)[0]);
	}

	public function testAChangeThatCannotBeSignedLeavesNothingBehind(): void
	{
		[$id] = $this->activated('perpetual', 'basico');
		// Un dato de la licencia que no se puede firmar: el pago, la condición, el evento y la auditoría se revierten.
		$this->fixture->owner->execute("UPDATE customers SET display_name=CONCAT('Nube',CHAR(1))");
		$this->expectException(\UnexpectedValueException::class);
		try {
			$this->pay($id, '', '300');
		} finally {
			self::assertNull($this->cloud($id));
			self::assertSame(
				0,
				(int) $this->fixture->owner->execute('SELECT COUNT(*) FROM license_cloud_events')->fetchColumn(),
			);
			self::assertSame(
				0,
				(int) $this->fixture->owner
					->execute("SELECT COUNT(*) FROM license_payments WHERE concept='cloud_addon'")
					->fetchColumn(),
			);
		}
	}

	public function testAddonPaymentsDoNotEnterTheCreditOfAPlanChange(): void
	{
		$this->setPrice('300');
		[$id] = $this->activated('annual', 'basico');
		$this->at('2026-11-20T16:00:00Z');
		$this->pay($id, '2026-11-20T10:00', '1000', 'Pago adelantado');
		$quote = $this->fixture->app->commercial->quotePlanChange($id, ['plan_id' => 'premium']);
		$parts = array_column($quote['credit_basis']['parts'] ?? [], 'payment_id');
		$cloud = $this->fixture->owner
			->execute("SELECT BIN_TO_UUID(payment_id) FROM license_payments WHERE concept='cloud_addon'")
			->fetchColumn();
		self::assertNotContains($cloud, $parts);
		self::assertNotContains(Uuid::bytes($cloud), $parts);
	}
}
