<?php

namespace App\Services;

use App\Models\Credito;
use App\Models\Pago;
use Carbon\CarbonImmutable;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use RuntimeException;

class PagoService
{
    public function __construct(
        private CuotaService $cuotaService
    ) {}

    /**
     * Verifica si una referencia ya fue utilizada.
     */
    public function verificarPagoDuplicado(
        string $referencia,
        int $creditoId,
        int $monto,
        string $fechaPago,
        string $tipo
    ): ?Pago {
        $pagoExistente = Pago::with('aplicaciones')
            ->where('referencia', $referencia)
            ->first();

        if (!$pagoExistente) {
            return null;
        }

        $datosCoinciden =
            (int) $pagoExistente->credito_id === $creditoId &&
            (int) $pagoExistente->monto === $monto &&
            $pagoExistente->fecha_pago->toDateString() === $fechaPago &&
            $pagoExistente->tipo === $tipo;

        if (!$datosCoinciden) {
            throw new RuntimeException(
                'La referencia ya existe con datos diferentes.'
            );
        }

        return $pagoExistente;
    }

    /**
     * Calcula la distribución FIFO de un pago.
     */
    public function distribuirPago(int $montoPago, iterable $cuotas): array
    {
        if ($montoPago <= 0) {
            throw new InvalidArgumentException(
                'El monto del pago debe ser mayor que cero.'
            );
        }

        $cuotasDisponibles = [];
        $saldoTotalPendiente = 0;

        foreach ($cuotas as $cuota) {
            $saldo = (int) $cuota->saldo_pendiente;

            if ($saldo < 0) {
                throw new InvalidArgumentException(
                    'El saldo pendiente no puede ser negativo.'
                );
            }

            $cuotasDisponibles[] = $cuota;
            $saldoTotalPendiente += $saldo;
        }

        if ($montoPago > $saldoTotalPendiente) {
            throw new InvalidArgumentException(
                'El pago supera el saldo total pendiente del crédito.'
            );
        }

        $restante = $montoPago;
        $aplicaciones = [];

        foreach ($cuotasDisponibles as $cuota) {
            if ($restante === 0) {
                break;
            }

            $saldo = (int) $cuota->saldo_pendiente;

            if ($saldo === 0) {
                continue;
            }

            $aplicado = min($restante, $saldo);

            $aplicaciones[] = [
                'cuota_id' => $cuota->id,
                'monto_aplicado' => $aplicado,
            ];

            $restante -= $aplicado;
        }

        return [
            'aplicaciones' => $aplicaciones,
            'monto_sin_aplicar' => $restante,
        ];
    }

    /**
     * Registra un abono y lo distribuye entre las cuotas.
     */
    public function registrarAbono(
        int $creditoId,
        string $referencia,
        int $monto,
        string $fechaPago
    ): array {
        if ($monto <= 0) {
            throw new InvalidArgumentException(
                'El monto del pago debe ser mayor que cero.'
            );
        }

        if (trim($referencia) === '') {
            throw new InvalidArgumentException(
                'La referencia del pago es obligatoria.'
            );
        }

        $fecha = CarbonImmutable::createFromFormat('!Y-m-d', $fechaPago);

        if (
            !$fecha ||
            $fecha->format('Y-m-d') !== $fechaPago
        ) {
            throw new InvalidArgumentException(
                'La fecha del pago no es válida.'
            );
        }

        if ($fecha->greaterThan(CarbonImmutable::today())) {
            throw new InvalidArgumentException(
                'La fecha del pago no puede ser futura.'
            );
        }

        $fechaPago = $fecha->toDateString();

        try {
            return DB::transaction(function () use (
                $creditoId,
                $referencia,
                $monto,
                $fechaPago
            ) {
                // Comprobamos primero si la referencia ya existe.
                $pagoExistente = $this->verificarPagoDuplicado(
                    $referencia,
                    $creditoId,
                    $monto,
                    $fechaPago,
                    'abono'
                );

                if ($pagoExistente) {
                    return [
                        'pago' => $pagoExistente,
                        'duplicado' => true,
                    ];
                }

                // Bloqueamos el crédito para evitar pagos simultáneos.
                $credito = Credito::whereKey($creditoId)
                    ->lockForUpdate()
                    ->firstOrFail();

                // Obtenemos las cuotas en orden FIFO.
                $cuotas = $credito->cuotas()
                    ->orderBy('numero_cuota')
                    ->lockForUpdate()
                    ->get();

                // Calculamos la distribución del pago.
                $distribucion = $this->distribuirPago(
                    $monto,
                    $cuotas
                );

                // Registramos el pago.
                $pago = $credito->pagos()->create([
                    'referencia' => $referencia,
                    'monto' => $monto,
                    'fecha_pago' => $fechaPago,
                    'tipo' => 'abono',
                ]);

                // Guardamos las aplicaciones y actualizamos los saldos.
                foreach ($distribucion['aplicaciones'] as $aplicacion) {
                    $cuota = $cuotas->firstWhere(
                        'id',
                        $aplicacion['cuota_id']
                    );

                    $nuevoSaldo = (int) $cuota->saldo_pendiente
                        - $aplicacion['monto_aplicado'];

                    $pago->aplicaciones()->create([
                        'cuota_id' => $cuota->id,
                        'monto_aplicado' => $aplicacion['monto_aplicado'],
                    ]);

                    $cuota->saldo_pendiente = $nuevoSaldo;

                    $cuota->estado = $this->cuotaService
                        ->determinarEstadoCuota(
                            $nuevoSaldo,
                            (int) $cuota->valor_cuota
                        );

                    $cuota->save();
                }

                return [
                    'pago' => $pago->load('aplicaciones.cuota'),
                    'duplicado' => false,
                ];
            });
        } catch (QueryException $exception) {
            // Si la referencia fue registrada por otra solicitud,
            // recuperamos el pago original después del rollback.
            if (!$this->esDuplicadoReferencia($exception)) {
                throw $exception;
            }

            $pagoOriginal = $this->verificarPagoDuplicado(
                $referencia,
                $creditoId,
                $monto,
                $fechaPago,
                'abono'
            );

            if (!$pagoOriginal) {
                throw $exception;
            }

            return [
                'pago' => $pagoOriginal,
                'duplicado' => true,
            ];
        }
    }

    /**
     * Identifica una violación del índice único de referencia.
     */
    private function esDuplicadoReferencia(
        QueryException $exception
    ): bool {
        $mensaje = strtolower($exception->getMessage());

        $esIndiceReferencia = str_contains(
            $mensaje,
            'pagos_referencia_unique'
        ) || str_contains(
            $mensaje,
            'pagos.referencia'
        ) || str_contains(
            $mensaje,
            'pagos.referencia'
        );

        $codigoMysql = (int) ($exception->errorInfo[1] ?? 0);
        $codigoSqlite = (int) ($exception->errorInfo[1] ?? 0);
        $estadoSql = $exception->errorInfo[0] ?? '';

        $esDuplicadoMysql = $codigoMysql === 1062;
        $esDuplicadoSqlite = $estadoSql === '23000'
            && $codigoSqlite === 19
            && str_contains($mensaje, 'referencia');

        return $esIndiceReferencia
            && ($esDuplicadoMysql || $esDuplicadoSqlite);
    }
}
