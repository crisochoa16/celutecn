<?php

namespace Tests\Feature;

use App\Models\Cliente;
use App\Models\Credito;
use App\Models\Cuota;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PagoControllerTest extends TestCase
{
    use RefreshDatabase;

    private int $creditoId;
    private string $fechaPago;

    protected function setUp(): void
    {
        parent::setUp();

        $cliente = Cliente::create([
            'cedula' => '1234567890',
            'nombres' => 'Carlos',
            'apellidos' => 'Prueba',
            'telefono' => '3001234567',
            'correo_electronico' => 'carlos@example.com',
            'direccion' => 'Dirección de prueba',
        ]);

        $credito = Credito::create([
            'cliente_id' => $cliente->id,
            'valor_equipo' => 250000,
            'cuota_inicial' => 50000,
            'monto_financiado' => 200000,
            'tasa_interes_mensual' => 2.00,
            'numero_cuotas' => 2,
            'total_credito' => 200000,
            'fecha_credito' => now()->subMonths(2)->toDateString(),
        ]);

        $this->creditoId = $credito->id;

        $this->fechaPago = now()->subDay()->toDateString();

        Cuota::create([
            'credito_id' => $credito->id,
            'numero_cuota' => 1,
            'valor_cuota' => 100000,
            'saldo_pendiente' => 100000,
            'fecha_vencimiento' => now()->addMonth()->toDateString(),
            'estado' => 'pendiente',
        ]);

        Cuota::create([
            'credito_id' => $credito->id,
            'numero_cuota' => 2,
            'valor_cuota' => 100000,
            'saldo_pendiente' => 100000,
            'fecha_vencimiento' => now()->addMonths(2)->toDateString(),
            'estado' => 'pendiente',
        ]);
    }

    private function datosPago(
        string $referencia = 'REF-001',
        int $monto = 150000
    ): array {
        return [
            'credito_id' => $this->creditoId,
            'referencia' => $referencia,
            'monto' => $monto,
            'fecha_pago' => $this->fechaPago,
        ];
    }

    public function test_registra_abono_y_lo_distribuye_en_orden_fifo(): void
    {
        $respuesta = $this->postJson(
            '/api/pagos/abonos',
            $this->datosPago()
        );

        $respuesta
            ->assertCreated()
            ->assertJsonPath('duplicado', false)
            ->assertJsonPath('mensaje', 'Pago registrado correctamente.');

        $this->assertDatabaseCount('pagos', 1);
        $this->assertDatabaseCount('aplicaciones_pagos', 2);

        $this->assertDatabaseHas('cuotas', [
            'credito_id' => $this->creditoId,
            'numero_cuota' => 1,
            'saldo_pendiente' => 0,
            'estado' => 'pagada',
        ]);

        $this->assertDatabaseHas('cuotas', [
            'credito_id' => $this->creditoId,
            'numero_cuota' => 2,
            'saldo_pendiente' => 50000,
            'estado' => 'parcial',
        ]);
    }

    public function test_repetir_el_mismo_pago_no_lo_registra_dos_veces(): void
    {
        $datos = $this->datosPago('REF-002', 60000);

        $primeraRespuesta = $this->postJson(
            '/api/pagos/abonos',
            $datos
        );

        $primeraRespuesta->assertCreated();

        $segundaRespuesta = $this->postJson(
            '/api/pagos/abonos',
            $datos
        );

        $segundaRespuesta
            ->assertOk()
            ->assertJsonPath('duplicado', true)
            ->assertJsonPath('mensaje', 'El pago ya había sido registrado.');

        $this->assertDatabaseCount('pagos', 1);
        $this->assertDatabaseCount('aplicaciones_pagos', 1);

        $this->assertDatabaseHas('cuotas', [
            'credito_id' => $this->creditoId,
            'numero_cuota' => 1,
            'saldo_pendiente' => 40000,
            'estado' => 'parcial',
        ]);
    }

    public function test_rechaza_una_referencia_existente_con_datos_diferentes(): void
    {
        $this->postJson(
            '/api/pagos/abonos',
            $this->datosPago('REF-003', 60000)
        )->assertCreated();

        $respuesta = $this->postJson(
            '/api/pagos/abonos',
            $this->datosPago('REF-003', 70000)
        );

        $respuesta
            ->assertStatus(409)
            ->assertJsonPath(
                'mensaje',
                'La referencia ya existe con datos diferentes.'
            );

        $this->assertDatabaseCount('pagos', 1);
        $this->assertDatabaseCount('aplicaciones_pagos', 1);

        $this->assertDatabaseHas('cuotas', [
            'credito_id' => $this->creditoId,
            'numero_cuota' => 1,
            'saldo_pendiente' => 40000,
        ]);
    }

    public function test_rechaza_un_pago_superior_al_saldo_pendiente(): void
    {
        $respuesta = $this->postJson(
            '/api/pagos/abonos',
            $this->datosPago('REF-004', 250000)
        );

        $respuesta
            ->assertUnprocessable()
            ->assertJsonPath(
                'mensaje',
                'El pago supera el saldo total pendiente del crédito.'
            );

        $this->assertDatabaseCount('pagos', 0);
        $this->assertDatabaseCount('aplicaciones_pagos', 0);

        $this->assertDatabaseHas('cuotas', [
            'credito_id' => $this->creditoId,
            'numero_cuota' => 1,
            'saldo_pendiente' => 100000,
        ]);
    }

    public function test_rechaza_un_credito_inexistente(): void
    {
        $datos = $this->datosPago('REF-005', 50000);
        $datos['credito_id'] = 999999;

        $respuesta = $this->postJson(
            '/api/pagos/abonos',
            $datos
        );

        $respuesta
            ->assertNotFound()
            ->assertJsonPath(
                'mensaje',
                'El crédito solicitado no existe.'
            );

        $this->assertDatabaseCount('pagos', 0);
        $this->assertDatabaseCount('aplicaciones_pagos', 0);
    }
}
