<?php

namespace Database\Seeders;

use App\Models\Cliente;
use App\Services\CreditoService;
use App\Services\PagoService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class CreditosDemoSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function () {
            // Evita cargar los mismos datos más de una vez.
            if (Cliente::whereBetween('cedula', [
                '1000000001',
                '1000000010',
            ])->exists()) {
                $this->command?->info(
                    'Los créditos de demostración ya existen.'
                );

                return;
            }

            $creditoService = app(CreditoService::class);
            $pagoService = app(PagoService::class);

            for ($i = 1; $i <= 10; $i++) {
                $fechaCredito = $i <= 3
                    ? Carbon::today()->subDays(10)->toDateString()
                    : Carbon::today()->subMonths(3)->toDateString();

                $credito = $creditoService->crearCredito([
                    'cliente' => [
                        'cedula' => (string) (1000000000 + $i),
                        'nombres' => 'Cliente Demo ' . $i,
                        'apellidos' => 'Celutecn',
                    ],
                    'credito' => [
                        'valor_equipo' => 1200000 + ($i * 100000),
                        'cuota_inicial' => 200000,
                        'numero_cuotas' => 6,
                        'fecha_credito' => $fechaCredito,
                    ],
                ]);

                $montoAbono = $i <= 8
                    ? 50000
                    : (int) $credito->total_credito;

                $pagoService->registrarAbono(
                    $credito->id,
                    'DEMO-ABONO-' . str_pad(
                        (string) $i,
                        2,
                        '0',
                        STR_PAD_LEFT
                    ),
                    $montoAbono,
                    Carbon::today()->toDateString()
                );
            }

            $this->command?->info(
                'Se crearon los 10 créditos de demostración.'
            );
        });
    }
}
