<?php
declare(strict_types=1);
namespace AdelPos\License\Domain;

final class Problem extends \RuntimeException
{
	/**
	 * @param ?array{subject: string, id: string, seen: int, current: int} $conflict qué cambió otro administrador
	 *     mientras se editaba (una licencia, un plan, un cliente…), con la versión que vio el formulario y la
	 *     actual. Solo lo llevan los conflictos de un formulario con su versión vieja (stale()).
	 */
	public function __construct(
		string $message,
		public readonly int $status = 422,
		public readonly ?array $conflict = null,
	) {
		parent::__construct($message);
	}

	/**
	 * Otro administrador guardó un cambio después de que se abrió el formulario (contrato §11 y etapa 6, Fase 1,
	 * punto 1.4). El panel vuelve a mostrar el formulario con lo escrito, dice qué cambió y pide confirmar otra vez:
	 * nunca guarda encima del cambio del otro sin esa confirmación.
	 */
	public static function stale(string $message, string $subject, string $id, int $seen, int $current): self
	{
		return new self($message, 409, ['subject' => $subject, 'id' => $id, 'seen' => $seen, 'current' => $current]);
	}
}
