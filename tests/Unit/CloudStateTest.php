<?php
declare(strict_types=1);
namespace AdelPos\License\Tests\Unit;

use AdelPos\License\Domain\CloudState;
use PHPUnit\Framework\TestCase;

/**
 * Cuándo conserva una licencia ADEL POS Cloud por plan aunque su plan ya no la incluya (contrato §11.5, C4; etapa 7),
 * y el motivo que dan el panel y el servidor mientras tanto.
 */
final class CloudStateTest extends TestCase
{
	private static function license(?string $source, ?string $until = '2026-12-16 16:00:00.000000'): array
	{
		return [
			'cloud_source' => $source,
			'cloud_until' => $source === null ? null : $until,
			'cloud_grace_days' => $source === null ? null : 5,
		];
	}

	public function testOnlyAFunctionByPlanWhosePlanNoLongerIncludesItIsKept(): void
	{
		$until = CloudState::keptByPlanUntil(self::license('plan'), false);
		self::assertNotNull($until);
		self::assertSame('2026-12-16T16:00:00+00:00', $until->format(DATE_ATOM));
		// Si su plan la incluye, es la regla de siempre («el plan ya la incluye»), no esta.
		self::assertNull(CloudState::keptByPlanUntil(self::license('plan'), true));
		// Un agregado, o una licencia sin la función, no la conservan por plan.
		self::assertNull(CloudState::keptByPlanUntil(self::license('addon'), false));
		self::assertNull(CloudState::keptByPlanUntil(self::license(null), false));
	}

	public function testTheReasonGivesTheUntilInTheZoneOfTheCustomer(): void
	{
		$until = new \DateTimeImmutable('2026-12-16T16:00:00Z');
		self::assertSame(
			'Incluida en el plan hasta el 16/12/2026 · 10:00 America/Monterrey; el agregado se puede activar después.',
			CloudState::keptByPlanReason($until, 'America/Monterrey'),
		);
		self::assertSame(
			'Incluida en el plan hasta el 16/12/2026 · 11:00 America/New_York; el agregado se puede activar después.',
			CloudState::keptByPlanReason($until, 'America/New_York'),
		);
	}
}
