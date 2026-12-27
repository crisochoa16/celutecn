<?php

namespace Tests\Unit;

use App\Services\CreditoService;
use PHPUnit\Framework\TestCase;

class CreditoServiceTest extends TestCase
{
    public function test_calcula_total_credito_con_interes_simple(): void
    {
        $servicio = new CreditoService();

        $total = $servicio->calcularTotalCredito(1000000, 6);

        $this->assertSame(1120000, $total);
    }

    public function test_distribuye_correctamente_el_total_en_las_cuotas(): void
    {
        $servicio = new CreditoService();

        $cuotas = $servicio->generarPlanCuotas(
            1120000,
            6,
            '2026-01-15'
        );

        $this->assertCount(6, $cuotas);
        $this->assertSame(186666, $cuotas[0]['valor_cuota']);
        $this->assertSame(186670, $cuotas[5]['valor_cuota']);

        $totalDistribuido = array_sum(
            array_column($cuotas, 'valor_cuota')
        );

        $this->assertSame(1120000, $totalDistribuido);
    }

    public function test_calcula_correctamente_vencimientos_al_final_del_mes(): void
    {
        $servicio = new CreditoService();

        $cuotas = $servicio->generarPlanCuotas(
            300000,
            3,
            '2026-01-31'
        );

        $this->assertSame('2026-02-28', $cuotas[0]['fecha_vencimiento']);
        $this->assertSame('2026-03-31', $cuotas[1]['fecha_vencimiento']);
        $this->assertSame('2026-04-30', $cuotas[2]['fecha_vencimiento']);
    }
}
