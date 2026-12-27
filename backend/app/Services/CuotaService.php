<?php

namespace App\Services;

use Carbon\CarbonImmutable;
use InvalidArgumentException;

class CuotaService
{
    /**
     * Determina el estado de una cuota según su saldo.
     */
    public function determinarEstadoCuota(int $saldoPendiente, int $valorCuota): string
    {
        if ($saldoPendiente < 0 || $saldoPendiente > $valorCuota || $valorCuota <= 0) {
            throw new InvalidArgumentException('Los valores de la cuota no son válidos.');
        }

        if ($saldoPendiente === 0) {
            return 'pagada';
        }

        if ($saldoPendiente < $valorCuota) {
            return 'parcial';
        }

        return 'pendiente';
    }

    /**
     * Determina si una cuota está en mora.
     * La mora comienza cuando han transcurrido más de 3 días desde el vencimiento.
     */
    public function estaEnMora(
        int $saldoPendiente,
        string $fechaVencimiento,
        string $fechaEvaluacion
    ): bool {
        if ($saldoPendiente < 0) {
            throw new InvalidArgumentException('El saldo pendiente no puede ser negativo.');
        }

        if ($saldoPendiente === 0) {
            return false;
        }

        $vencimiento = CarbonImmutable::parse($fechaVencimiento)->startOfDay();
        $evaluacion = CarbonImmutable::parse($fechaEvaluacion)->startOfDay();

        return $evaluacion->greaterThan($vencimiento->addDays(3));
    }

    /**
     * Determina dinámicamente el estado general de un crédito.
     */
    public function determinarEstadoCredito(iterable $cuotas, string $fechaEvaluacion): string
    {
        $tieneSaldoPendiente = false;

        foreach ($cuotas as $cuota) {
            $saldo = (int) $cuota->saldo_pendiente;

            if ($saldo > 0) {
                $tieneSaldoPendiente = true;

                if ($this->estaEnMora(
                    $saldo,
                    $cuota->fecha_vencimiento->toDateString(),
                    $fechaEvaluacion
                )) {
                    return 'en mora';
                }
            }
        }

        return $tieneSaldoPendiente ? 'al día' : 'terminado';
    }
}
