<?php
declare(strict_types=1);
namespace AdelPos\License\Tests\Unit;

use AdelPos\License\Domain\CloudEntitlement;
use PHPUnit\Framework\TestCase;

/** ADEL POS Cloud por plan (contrato §11.5): la condición que queda después de cada operación. */
final class CloudEntitlementTest extends TestCase
{
	private static function at(string $instant): \DateTimeImmutable
	{
		return new \DateTimeImmutable($instant);
	}

	private static function license(
		string $type,
		?string $expires = '2026-12-16T16:00:00Z',
		bool $activated = true,
	): array {
		return [
			'license_type' => $type,
			'activated' => $activated,
			'expires_at' => $expires === null ? null : self::at($expires),
			'grace_days' => $type === 'subscription' ? 5 : 0,
		];
	}

	private static function plan(string $until, int $grace = 5): array
	{
		return [
			'source' => 'plan',
			'until' => self::at($until),
			'grace_days' => $grace,
			'anchor_day' => null,
			'anchor_local_time' => null,
		];
	}

	private static function addon(string $until, ?int $day = null): array
	{
		return [
			'source' => 'addon',
			'until' => self::at($until),
			'grace_days' => 5,
			'anchor_day' => $day,
			'anchor_local_time' => $day === null ? null : '10:00:00.000000',
		];
	}

	/** [origen, until en UTC, tolerancia] o null. */
	private static function decide(
		?array $state,
		array $license,
		bool $includes,
		string $cause,
		string $now = '2026-11-20T16:00:00Z',
		?array $pending = null,
	): ?array {
		$result = CloudEntitlement::decide($state, $license, $includes, $pending, $cause, self::at($now));
		return $result === null
			? null
			: [$result['source'], $result['until']->format('Y-m-d\TH:i:s\Z'), $result['grace_days']];
	}

	public function testByPlanInSubscriptionsAndTrialsUntilTheirExpiry(): void
	{
		self::assertSame(
			['plan', '2026-12-16T16:00:00Z', 5],
			self::decide(null, self::license('subscription'), true, 'activation'),
		);
		self::assertSame(
			['plan', '2026-12-01T16:00:00Z', 0],
			self::decide(null, self::license('trial', '2026-12-01T16:00:00Z'), true, 'activation'),
		);
		// Sin activar no hay fechas ni función.
		self::assertNull(self::decide(null, self::license('subscription', null, false), true, 'activation'));
	}

	public function testAPerpetualNeverHasItByPlanAndKeepsItsAddon(): void
	{
		self::assertNull(self::decide(null, self::license('perpetual', null), true, 'activation'));
		self::assertNull(
			self::decide(self::plan('2026-12-01T16:00:00Z', 0), self::license('perpetual', null), true, 'conversion'),
		);
		$addon = self::addon('2026-12-20T16:00:00Z', 20);
		$kept = CloudEntitlement::decide(
			$addon,
			self::license('perpetual', null),
			true,
			null,
			'plan_change',
			self::at('2026-11-20T16:00:00Z'),
		);
		self::assertSame($addon, $kept);
	}

	public function testAPlanThatIncludesItEndsTheAddon(): void
	{
		self::assertSame(
			['plan', '2026-12-16T16:00:00Z', 5],
			self::decide(self::addon('2026-12-01T16:00:00Z'), self::license('subscription'), true, 'plan_change'),
		);
	}

	public function testAScheduledDowngradeLimitsItToItsInstant(): void
	{
		$pending = ['effective_at' => self::at('2026-12-16T16:00:00Z'), 'includes_cloud' => false];
		self::assertSame(
			['plan', '2026-12-16T16:00:00Z', 5],
			self::decide(
				null,
				self::license('subscription', '2027-01-16T16:00:00Z'),
				true,
				'renewal',
				'2026-12-01T16:00:00Z',
				$pending,
			),
		);
		// Una bajada a un plan que también la incluye no la limita.
		$pending['includes_cloud'] = true;
		self::assertSame(
			['plan', '2027-01-16T16:00:00Z', 5],
			self::decide(
				null,
				self::license('subscription', '2027-01-16T16:00:00Z'),
				true,
				'renewal',
				'2026-12-01T16:00:00Z',
				$pending,
			),
		);
		// Al aplicarse, el plan nuevo no la incluye: termina.
		self::assertNull(
			self::decide(
				self::plan('2026-12-16T16:00:00Z'),
				self::license('subscription'),
				false,
				'scheduled_change',
				'2026-12-16T16:00:00Z',
			),
		);
	}

	public function testWithoutThePlanTheAddonStaysWithinTheExpiry(): void
	{
		self::assertSame(
			['addon', '2026-12-10T16:00:00Z', 5],
			self::decide(self::addon('2026-12-10T16:00:00Z'), self::license('subscription'), false, 'renewal'),
		);
		// Un periodo nuevo más corto la recorta a su vencimiento.
		self::assertSame(
			['addon', '2026-12-16T16:00:00Z', 5],
			self::decide(self::addon('2027-01-16T16:00:00Z'), self::license('subscription'), false, 'plan_change'),
		);
		self::assertNull(self::decide(null, self::license('subscription'), false, 'renewal'));
	}

	public function testWhenThePlanStopsIncludingItItIsKeptButNeverExtended(): void
	{
		$state = self::plan('2026-12-16T16:00:00Z');
		$renewed = self::license('subscription', '2027-01-16T16:00:00Z');
		// Renovación anticipada o en su tolerancia: el mismo until.
		self::assertSame(
			['plan', '2026-12-16T16:00:00Z', 5],
			self::decide($state, $renewed, false, 'renewal', '2026-12-01T16:00:00Z'),
		);
		self::assertSame(
			['plan', '2026-12-16T16:00:00Z', 5],
			self::decide($state, $renewed, false, 'renewal', '2026-12-21T15:59:59Z'),
		);
		// Pasada su tolerancia, termina.
		self::assertNull(self::decide($state, $renewed, false, 'renewal', '2026-12-21T16:00:00Z'));
		// Una subida a un plan que no la incluye, con un periodo nuevo más corto: no pasa de su vencimiento.
		self::assertSame(
			['plan', '2026-12-10T16:00:00Z', 5],
			self::decide($state, self::license('subscription', '2026-12-10T16:00:00Z'), false, 'plan_change'),
		);
	}

	public function testItEndsWhenATrialChangesPlanOrIsConvertedAndAtTheScheduledDowngrade(): void
	{
		$trial = self::plan('2026-12-01T16:00:00Z', 0);
		self::assertNull(self::decide($trial, self::license('trial', '2026-12-01T16:00:00Z'), false, 'plan_change'));
		self::assertNull(self::decide($trial, self::license('subscription'), false, 'conversion'));
		// Una suscripción que cambia de plan la conserva hasta su vencimiento pagado.
		self::assertNotNull(
			self::decide(self::plan('2026-12-16T16:00:00Z'), self::license('subscription'), false, 'plan_change'),
		);
	}

	public function testOnlyTheOperationsOfTheContractDecideIt(): void
	{
		$this->expectException(\InvalidArgumentException::class);
		CloudEntitlement::decide(
			null,
			self::license('subscription'),
			true,
			null,
			'transfer',
			self::at('2026-11-20T16:00:00Z'),
		);
	}
}
