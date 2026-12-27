<?php

namespace Tests\Unit;

use App\Models\Cuota;
use App\Services\CuotaService;
use App\Services\PagoService;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

class PagoServiceTest extends TestCase
{
    private PagoService $servicio;

    protected function setUp(): void
    {
        parent::setUp();

        $this->servicio = new PagoService(new CuotaService());
    }

    private function crearCuota(int $id, int $saldo): Cuota
    {
        $cuota = new Cuota();

        $cuota->id = $id;
        $cuota->saldo_pendiente = $saldo;

        return $cuota;
    }

    public function test_distribuye_un_pago_en_orden_fifo(): void
    {
        $cuotas = [
            $this->crearCuota(1, 100000),
            $this->crearCuota(2, 100000),
            $this->crearCuota(3, 100000),
        ];

        $resultado = $this->servicio->distribuirPago(
            150000,
            $cuotas
        );

        $this->assertSame([
            [
                'cuota_id' => 1,
                'monto_aplicado' => 100000,
            ],
            [
                'cuota_id' => 2,
                'monto_aplicado' => 50000,
            ],
        ], $resultado['aplicaciones']);

        $this->assertSame(0, $resultado['monto_sin_aplicar']);
    }

    public function test_omite_cuotas_que_ya_estan_pagadas(): void
    {
        $cuotas = [
            $this->crearCuota(1, 0),
            $this->crearCuota(2, 50000),
        ];

        $resultado = $this->servicio->distribuirPago(
            30000,
            $cuotas
        );

        $this->assertSame([
            [
                'cuota_id' => 2,
                'monto_aplicado' => 30000,
            ],
        ], $resultado['aplicaciones']);
    }

    public function test_rechaza_pagos_superiores_al_saldo_pendiente(): void
    {
        $this->expectException(InvalidArgumentException::class);

        $cuotas = [
            $this->crearCuota(1, 100000),
        ];

        $this->servicio->distribuirPago(150000, $cuotas);
    }

    public function test_rechaza_pagos_con_monto_cero(): void
    {
        $this->expectException(InvalidArgumentException::class);

        $this->servicio->distribuirPago(
            0,
            [$this->crearCuota(1, 100000)]
        );
    }

    public function test_rechaza_pagos_con_monto_negativo(): void
    {
        $this->expectException(InvalidArgumentException::class);

        $this->servicio->distribuirPago(
            -10000,
            [$this->crearCuota(1, 100000)]
        );
    }
}
