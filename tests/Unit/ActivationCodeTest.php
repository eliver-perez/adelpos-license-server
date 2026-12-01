<?php
declare(strict_types=1);
namespace AdelPos\License\Tests\Unit;

use AdelPos\License\Domain\ActivationCode;
use PHPUnit\Framework\TestCase;

/** Formato del código comercial, exactamente como lo escribe el contrato V1.1 (§8.3). */
final class ActivationCodeTest extends TestCase
{
	public function testRepresentativeRandomCodesUseExactAlphabetAndDoNotCollide(): void
	{
		$seen = [];
		for ($i = 0; $i < 10000; ++$i) {
			$code = ActivationCode::generate();
			self::assertMatchesRegularExpression('/\A[2-9A-HJKMNP-Z]{3}(?:-[2-9A-HJKMNP-Z]{4}){3}\z/', $code);
			self::assertArrayNotHasKey($code, $seen);
			$seen[$code] = true;
		}
		self::assertGreaterThan(74, 15 * log(strlen(ActivationCode::ALPHABET), 2));
	}

	public function testTheAlphabetIsTheContractsThirtyOneSymbols(): void
	{
		// El alfabeto tal como lo escribe el contrato: sin 0, 1, I, L ni O.
		self::assertSame('23456789ABCDEFGHJKMNPQRSTUVWXYZ', ActivationCode::ALPHABET);
		self::assertSame(31, strlen(ActivationCode::ALPHABET));
		self::assertSame(31, count(array_unique(str_split(ActivationCode::ALPHABET))));
		foreach (['0', '1', 'I', 'L', 'O'] as $excluded) {
			self::assertStringNotContainsString($excluded, ActivationCode::ALPHABET);
		}
		self::assertSame(15, ActivationCode::LENGTH);
	}

	public function testEverySymbolCanAppearInEveryPositionIndependently(): void
	{
		// Cada uno de los 15 símbolos se elige al azar de forma independiente: en 6 000 códigos, cada símbolo
		// del alfabeto aparece en cada posición. La probabilidad de que falte alguno por azar es menor a 1e-80.
		$counts = array_fill(0, 15, []);
		for ($i = 0; $i < 6000; ++$i) {
			$raw = str_replace('-', '', ActivationCode::generate());
			self::assertSame(15, strlen($raw));
			foreach (str_split($raw) as $position => $symbol) {
				$counts[$position][$symbol] = ($counts[$position][$symbol] ?? 0) + 1;
			}
		}
		foreach ($counts as $position => $symbols) {
			self::assertCount(31, $symbols, 'posición ' . $position);
		}
	}

	public function testThereIsNoCheckDigit(): void
	{
		// Sin dígito de control, cualquier combinación de 15 símbolos del alfabeto es un código bien formado:
		// cambiar uno solo de sus símbolos deja otro código válido.
		$alphabet = ActivationCode::ALPHABET;
		$base = 'K7M9R3X6TVP8CHD';
		for ($position = 0; $position < 15; ++$position) {
			foreach (str_split($alphabet) as $symbol) {
				$raw = substr_replace($base, $symbol, $position, 1);
				self::assertNotNull(ActivationCode::normalize($raw), $raw);
			}
		}
		self::assertSame('222-2222-2222-2222', ActivationCode::normalize(str_repeat('2', 15)));
		self::assertSame('ZZZ-ZZZZ-ZZZZ-ZZZZ', ActivationCode::normalize(str_repeat('z', 15)));
	}

	public function testNormalizationAndStrictRejection(): void
	{
		foreach (['K7M-9R3X-6TVP-8CHD', 'k7m9r3x6tvp8chd', ' k7m-9r3x-6tvp-8chd '] as $value) {
			self::assertSame('K7M-9R3X-6TVP-8CHD', ActivationCode::normalize($value));
		}
		foreach (
			[
				'K7I-9R3X-6TVP-8CHD',
				'K7L-9R3X-6TVP-8CHD',
				'K7O-9R3X-6TVP-8CHD',
				'K70-9R3X-6TVP-8CHD',
				'K71-9R3X-6TVP-8CHD',
				'K7M-9R3X6-TVP-8CHD',
				'K7M 9R3X 6TVP 8CHD',
				'ADELPOS-123456789012345',
				'Ｋ7M-9R3X-6TVP-8CHD',
				'',
				"K7M-9R3X-6TVP-8C\nHD",
			]
			as $value
		) {
			self::assertNull(ActivationCode::normalize($value));
		}
	}

	public function testAcceptedInputIsExactlyWhatTheContractLists(): void
	{
		// Con o sin guiones, en mayúsculas, minúsculas o mezcladas, y con espacios al inicio o al final.
		foreach (
			[
				'K7M-9R3X-6TVP-8CHD',
				'K7M9R3X6TVP8CHD',
				'k7m-9r3x-6tvp-8chd',
				'k7m9r3x6tvp8chd',
				'K7m-9r3X-6tVp-8cHd',
				'   K7M-9R3X-6TVP-8CHD',
				'K7M9R3X6TVP8CHD   ',
				'  k7m-9r3x-6tvp-8chd  ',
			]
			as $value
		) {
			self::assertSame('K7M-9R3X-6TVP-8CHD', ActivationCode::normalize($value), $value);
		}
		// Cualquier otro texto está mal formado.
		foreach (
			[
				// Guiones en otra agrupación, de más, de menos o en los extremos.
				'K7M9-R3X6-TVP8-CHD',
				'K7M-9R3X-6TVP8CHD',
				'K7M-9R3X6TVP8CHD',
				'K7M9R3X-6TVP-8CHD',
				'K7M--9R3X-6TVP-8CHD',
				'-K7M-9R3X-6TVP-8CHD',
				'K7M-9R3X-6TVP-8CHD-',
				'K7M_9R3X_6TVP_8CHD',
				// Símbolos de más o de menos.
				'K7M-9R3X-6TVP-8CH',
				'K7M-9R3X-6TVP-8CHDD',
				'K7M9R3X6TVP8CH',
				'K7M9R3X6TVP8CHDD',
				// Espacios en medio.
				'K7M- 9R3X-6TVP-8CHD',
				'K7M9R3X 6TVP8CHD',
				// Solo espacios: un tabulador, un salto de línea, un espacio duro o un nulo no son espacios.
				"\tK7M-9R3X-6TVP-8CHD",
				"K7M-9R3X-6TVP-8CHD\n",
				"\rK7M-9R3X-6TVP-8CHD",
				"K7M-9R3X-6TVP-8CHD\x0B",
				"K7M-9R3X-6TVP-8CHD\0",
				"\u{00A0}K7M-9R3X-6TVP-8CHD",
				'   ',
			]
			as $value
		) {
			self::assertNull(ActivationCode::normalize($value), json_encode($value));
		}
	}
}
