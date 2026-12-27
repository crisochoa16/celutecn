<?php

namespace Tests\Feature;

use App\Models\Cliente;
use App\Models\Credito;
use App\Models\Pago;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CreditoControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_puede_crear_un_credito_con_su_plan_de_cuotas_y_pago_inicial(): void
    {
        $respuesta = $this->postJson('/api/creditos', [
            'cliente' => [
                'cedula' => '1234567890',
                'nombres' => 'Carlos',
                'apellidos' => 'Ramirez',
            ],
            'credito' => [
                'valor_equipo' => 1200000,
                'cuota_inicial' => 200000,
                'numero_cuotas' => 6,
                'fecha_credito' => '2027-01-31',
            ],
        ]);

        $respuesta->assertCreated();

        $this->assertDatabaseHas('clientes', [
            'cedula' => '1234567890',
        ]);

        $this->assertDatabaseHas('creditos', [
            'valor_equipo' => 1200000,
            'monto_financiado' => 1000000,
            'total_credito' => 1120000,
        ]);

       $this->assertDatabaseHas('cuotas', [
            'numero_cuota' => 1,
            'valor_cuota' => 186666,
        ]);

        $this->assertDatabaseHas('cuotas', [
            'numero_cuota' => 1,
            'fecha_vencimiento' => '2027-02-28 00:00:00',
        ]);

        $this->assertDatabaseHas('cuotas', [
            'numero_cuota' => 6,
            'valor_cuota' => 186670,
        ]);

        $this->assertDatabaseHas('cuotas', [
            'numero_cuota' => 6,
            'fecha_vencimiento' => '2027-07-31 00:00:00',
        ]);

        $this->assertDatabaseHas('pagos', [
            'monto' => 200000,
            'tipo' => 'inicial',
        ]);
    }

    public function test_reutiliza_cliente_con_la_misma_cedula(): void
    {
        Cliente::create([
            'cedula' => '1234567890',
            'nombres' => 'Carlos',
            'apellidos' => 'Ramirez',
        ]);

        $this->postJson('/api/creditos', [
            'cliente' => [
                'cedula' => '1234567890',
                'nombres' => 'Otro nombre',
                'apellidos' => 'Otro apellido',
            ],
            'credito' => [
                'valor_equipo' => 1200000,
                'cuota_inicial' => 200000,
                'numero_cuotas' => 6,
                'fecha_credito' => '2027-01-31',
            ],
        ])->assertCreated();

        $this->assertDatabaseCount('clientes', 1);
        $this->assertDatabaseCount('creditos', 1);

        $this->assertDatabaseHas('clientes', [
            'cedula' => '1234567890',
            'nombres' => 'Carlos',
        ]);
    }

    public function test_rechaza_una_cuota_inicial_igual_o_mayor_al_valor_del_equipo(): void
    {
        $respuesta = $this->postJson('/api/creditos', [
            'cliente' => [
                'cedula' => '1234567890',
                'nombres' => 'Carlos',
                'apellidos' => 'Ramirez',
            ],
            'credito' => [
                'valor_equipo' => 1200000,
                'cuota_inicial' => 1200000,
                'numero_cuotas' => 6,
                'fecha_credito' => '2027-01-31',
            ],
        ]);

        $respuesta->assertUnprocessable();

        $this->assertDatabaseCount('creditos', 0);
        $this->assertDatabaseCount('pagos', 0);
    }

    public function test_rechaza_un_numero_de_cuotas_fuera_del_rango_permitido(): void
    {
        $respuesta = $this->postJson('/api/creditos', [
            'cliente' => [
                'cedula' => '1234567890',
                'nombres' => 'Carlos',
                'apellidos' => 'Ramirez',
            ],
            'credito' => [
                'valor_equipo' => 1200000,
                'cuota_inicial' => 200000,
                'numero_cuotas' => 13,
                'fecha_credito' => '2027-01-31',
            ],
        ]);

        $respuesta->assertUnprocessable();

        $this->assertDatabaseCount('creditos', 0);
    }
}
