<?php

namespace App\Services;

use App\Models\Cliente;
use App\Models\Credito;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;

class CreditoService
{
    /**
     * Calcula el valor total con interés simple del 2% mensual.
     */
    public function calcularTotalCredito(
        int $montoFinanciado,
        int $numeroCuotas
    ): int {
        if ($montoFinanciado < 0 || $numeroCuotas < 1 || $numeroCuotas > 12) {
            throw new InvalidArgumentException(
                'Los valores del crédito no son válidos.'
            );
        }

        $numerador = $montoFinanciado * (100 + (2 * $numeroCuotas));

        return intdiv($numerador + 50, 100);
    }

    /**
     * Genera el plan de cuotas del crédito.
     */
    public function generarPlanCuotas(
        int $totalCredito,
        int $numeroCuotas,
        string $fechaCredito
    ): array {
        if ($totalCredito < 0 || $numeroCuotas < 1 || $numeroCuotas > 12) {
            throw new InvalidArgumentException(
                'Los valores del plan de cuotas no son válidos.'
            );
        }

        $valorBase = intdiv($totalCredito, $numeroCuotas);
        $fechaInicial = CarbonImmutable::parse($fechaCredito);

        $cuotas = [];

        for ($i = 1; $i <= $numeroCuotas; $i++) {
            $valorCuota = $i === $numeroCuotas
                ? $totalCredito - ($valorBase * ($numeroCuotas - 1))
                : $valorBase;

            $fechaVencimiento = $fechaInicial
                ->addMonthsNoOverflow($i)
                ->toDateString();

            $cuotas[] = [
                'numero_cuota' => $i,
                'valor_cuota' => $valorCuota,
                'saldo_pendiente' => $valorCuota,
                'fecha_vencimiento' => $fechaVencimiento,
                'estado' => 'pendiente',
            ];
        }

        return $cuotas;
    }

    /**
     * Crea un crédito, sus cuotas y el pago inicial.
     * Si el cliente ya existe, reutiliza su registro.
     */
    public function crearCredito(array $datos): Credito
    {
        return DB::transaction(function () use ($datos) {

            $datosCliente = $datos['cliente'];
            $datosCredito = $datos['credito'];

            $cliente = Cliente::firstOrCreate(
                [
                    'cedula' => $datosCliente['cedula'],
                ],
                [
                    'nombres' => $datosCliente['nombres'],
                    'apellidos' => $datosCliente['apellidos'],
                    'telefono' => $datosCliente['telefono'] ?? null,
                    'correo_electronico' => $datosCliente['correo_electronico'] ?? null,
                    'direccion' => $datosCliente['direccion'] ?? null,
                ]
            );

            $valorEquipo = (int) $datosCredito['valor_equipo'];
            $cuotaInicial = (int) $datosCredito['cuota_inicial'];
            $numeroCuotas = (int) $datosCredito['numero_cuotas'];
            $fechaCredito = $datosCredito['fecha_credito'];

            if ($valorEquipo <= 0 || $cuotaInicial <= 0 || $cuotaInicial >= $valorEquipo) {
                throw new InvalidArgumentException(
                    'La cuota inicial debe ser mayor que cero y menor que el valor del equipo.'
                );
            }

            if ($numeroCuotas < 1 || $numeroCuotas > 12) {
                throw new InvalidArgumentException(
                    'El número de cuotas debe estar entre 1 y 12.'
                );
            }

            $montoFinanciado = $valorEquipo - $cuotaInicial;

            $totalCredito = $this->calcularTotalCredito(
                $montoFinanciado,
                $numeroCuotas
            );

            $credito = $cliente->creditos()->create([
                'valor_equipo' => $valorEquipo,
                'cuota_inicial' => $cuotaInicial,
                'monto_financiado' => $montoFinanciado,
                'tasa_interes_mensual' => '2.00',
                'numero_cuotas' => $numeroCuotas,
                'total_credito' => $totalCredito,
                'fecha_credito' => $fechaCredito,
            ]);

            $planCuotas = $this->generarPlanCuotas(
                $totalCredito,
                $numeroCuotas,
                $fechaCredito
            );

            $credito->cuotas()->createMany($planCuotas);

            // El pago inicial se registra como histórico.
            // No se aplica a ninguna cuota mensual.
            $credito->pagos()->create([
                'referencia' => 'INI-' . Str::uuid(),
                'monto' => $cuotaInicial,
                'fecha_pago' => $fechaCredito,
                'tipo' => 'inicial',
            ]);

            return $credito->load([
                'cliente',
                'cuotas',
                'pagos',
            ]);
        });
    }
}
