<?php

namespace Tests\Unit;

use App\Services\CuotaService;
use PHPUnit\Framework\TestCase;

class CuotaServiceTest extends TestCase
{
    private CuotaService $servicio;

    protected function setUp(): void
    {
        parent::setUp();

        $this->servicio = new CuotaService();
    }

    public function test_determina_correctamente_los_tres_estados_de_una_cuota(): void
    {
        $this->assertSame(
            'pendiente',
            $this->servicio->determinarEstadoCuota(100000, 100000)
        );

        $this->assertSame(
            'parcial',
            $this->servicio->determinarEstadoCuota(40000, 100000)
        );

        $this->assertSame(
            'pagada',
            $this->servicio->determinarEstadoCuota(0, 100000)
        );
    }

    public function test_no_hay_mora_durante_los_tres_dias_de_gracia(): void
    {
        $this->assertFalse(
            $this->servicio->estaEnMora(
                100000,
                '2026-01-01',
                '2026-01-04'
            )
        );
    }

    public function test_hay_mora_al_cuarto_dia_de_vencimiento(): void
    {
        $this->assertTrue(
            $this->servicio->estaEnMora(
                100000,
                '2026-01-01',
                '2026-01-05'
            )
        );
    }

    public function test_una_cuota_pagada_no_genera_mora(): void
    {
        $this->assertFalse(
            $this->servicio->estaEnMora(
                0,
                '2026-01-01',
                '2026-01-10'
            )
        );
    }
}
