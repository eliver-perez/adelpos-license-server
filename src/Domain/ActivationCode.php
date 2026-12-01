<?php
declare(strict_types=1);
namespace AdelPos\License\Domain;

/**
 * Código comercial de una licencia (contrato §8.3):
 * - 15 símbolos del alfabeto de 31 (sin 0, 1, I, L ni O), elegidos al azar de forma independiente;
 * - se muestra en grupos de 3, 4, 4 y 4 separados por guiones;
 * - no lleva dígito de control.
 */
final class ActivationCode
{
	// 31 símbolos y 15 sorteos independientes: 74.31 bits. Ningún dígito de control consume bits secretos.
	public const ALPHABET = '23456789ABCDEFGHJKMNPQRSTUVWXYZ';

	public const LENGTH = 15;

	public static function generate(): string
	{
		$raw = '';
		for ($i = 0; $i < self::LENGTH; ++$i) {
			$raw .= self::ALPHABET[random_int(0, strlen(self::ALPHABET) - 1)];
		}
		return self::format($raw);
	}

	/**
	 * Forma canónica del código, o null si está mal formado. Se acepta con o sin guiones (exactamente en
	 * la agrupación 3-4-4-4, o los 15 símbolos seguidos), en mayúsculas o minúsculas y con espacios al
	 * inicio o al final. Solo el espacio: un tabulador, un salto de línea o cualquier otro carácter es
	 * texto mal formado (contrato §8.3).
	 */
	public static function normalize(string $input): ?string
	{
		$value = strtoupper(trim($input, ' '));
		$chars = '[' . self::ALPHABET . ']';
		if (
			!preg_match(
				'/\A(?:' . $chars . '{15}|' . $chars . '{3}-' . $chars . '{4}-' . $chars . '{4}-' . $chars . '{4})\z/',
				$value,
			)
		) {
			return null;
		}
		return self::format(str_replace('-', '', $value));
	}

	private static function format(string $raw): string
	{
		return substr($raw, 0, 3) . '-' . substr($raw, 3, 4) . '-' . substr($raw, 7, 4) . '-' . substr($raw, 11, 4);
	}
}
