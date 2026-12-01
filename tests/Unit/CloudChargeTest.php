<?php
declare(strict_types=1);
namespace AdelPos\License\Tests\Unit;

use AdelPos\License\Domain\{CalendarPeriod, CloudCharge, CloudChargeRefused, Money};
use AdelPos\License\Tests\ContractSchemas;
use PHPUnit\Framework\TestCase;

/**
 * Cobro del agregado ADEL POS Cloud (contrato §11.5): el cálculo del servidor reproduce, uno por uno, los cobros
 * documentados en los archivos de prueba del contrato, que se calcularon a mano y sin el código del servidor.
 */
final class CloudChargeTest extends TestCase
{
	private static function instant(?string $value): ?\DateTimeImmutable
	{
		return $value === null ? null : new \DateTimeImmutable($value);
	}

	/** @return array{0: array, 1: ?array} la licencia y el agregado de un caso, como los recibe CloudCharge */
	private static function inputs(array $case): array
	{
		$license = [
			'license_type' => $case['license']['license_type'],
			'expires_at' => self::instant($case['license']['expires_at'] ?? null),
			'anchor_day' => $case['license']['anchor_day'] ?? null,
			'anchor_local_time' => $case['license']['anchor_local_time'] ?? null,
		];
		$addon = null;
		if ($case['addon'] !== null) {
			$addon = [
				'until' => self::instant($case['addon']['until']),
				'anchor_day' => $case['addon']['anchor_day'] ?? null,
				'anchor_local_time' => $case['addon']['anchor_local_time'] ?? null,
			];
		}
		return [$license, $addon];
	}

	public function testEveryDocumentedChargeIsReproducedExactly(): void
	{
		$cases = ContractSchemas::vectors()['cloud_charges'];
		self::assertCount(25, $cases);
		foreach ($cases as $case) {
			[$license, $addon] = self::inputs($case);
			$price = $case['monthly_price'] === null ? null : Money::parse($case['monthly_price'], 'Precio');
			$expected = $case['expected'];
			try {
				$charge = CloudCharge::quote(
					$license,
					$addon,
					new \DateTimeImmutable($case['paid_at']),
					$price,
					$case['time_zone'],
				);
			} catch (CloudChargeRefused $refused) {
				self::assertSame('refused', $expected['result'], $case['name']);
				self::assertSame($expected['reason'], $refused->reason, $case['name']);
				continue;
			}
			self::assertSame('charged', $expected['result'], $case['name']);
			self::assertSame(
				[
					$expected['kind'],
					$expected['prorated'],
					$expected['days_remaining'],
					$expected['days_period'],
					$expected['amount'],
					$expected['covers_from'],
					$expected['until'],
					$expected['anchor_day'],
					$expected['anchor_local_time'],
				],
				[
					$charge['kind'],
					$charge['prorated'],
					$charge['days_remaining'],
					$charge['days_period'],
					$charge['amount'] === null ? null : Money::toSql($charge['amount']),
					CalendarPeriod::utc($charge['covers_from']),
					CalendarPeriod::utc($charge['until']),
					$charge['anchor_day'],
					$charge['anchor_local_time'],
				],
				$case['name'],
			);
		}
	}

	public function testTheDaysAreCountedWithTheLocalDateOfThePaymentNotTheUtcOne(): void
	{
		// Cortes el 16 a las 10:00 en Monterrey (UTC−6). Un pago el 1 de diciembre a las 20:00 locales ya es el 2
		// de diciembre en UTC, pero cuenta desde el 1: 15 de 30 días.
		$charge = CloudCharge::quote(
			[
				'license_type' => 'subscription',
				'expires_at' => new \DateTimeImmutable('2027-11-16T16:00:00Z'),
				'anchor_day' => 16,
				'anchor_local_time' => '10:00:00.000000',
			],
			null,
			new \DateTimeImmutable('2026-12-02T02:00:00Z'),
			30000,
			'America/Monterrey',
		);
		self::assertSame(
			[15, 30, 15000, '2026-12-16T16:00:00.000000Z'],
			[
				$charge['days_remaining'],
				$charge['days_period'],
				$charge['amount'],
				CalendarPeriod::utc($charge['until']),
			],
		);
	}
}
