<?php
declare(strict_types=1);
namespace AdelPos\License\Domain;

/**
 * Un pago del agregado ADEL POS Cloud que no se puede registrar (contrato §11.5). Su motivo es un texto estable:
 * «exceeds_license_period» cuando el corte que tocaría pasa del vencimiento de la suscripción.
 */
final class CloudChargeRefused extends \RuntimeException
{
	public function __construct(public readonly string $reason)
	{
		parent::__construct('ADEL POS Cloud charge refused: ' . $reason);
	}
}
