<?php

namespace App\Http\Controllers;

use App\Models\Credito;
use App\Services\CreditoService;
use App\Services\CuotaService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use InvalidArgumentException;

class CreditoController extends Controller
{
    public function __construct(
        private CreditoService $creditoService,
        private CuotaService $cuotaService
    ) {}

    public function index(Request $request): JsonResponse
    {
        $consulta = Credito::with('cliente', 'cuotas');

        if ($request->filled('cedula')) {
            $consulta->whereHas('cliente', function ($query) use ($request) {
                $query->where('cedula', $request->cedula);
            });
        }

        $creditos = $consulta->latest()->get();

        $resultado = $creditos->map(function ($credito) {
            $saldoPendiente = (int) $credito->cuotas->sum('saldo_pendiente');

            return [
                'id' => $credito->id,
                'cedula' => $credito->cliente->cedula,
                'cliente' => trim(
                    $credito->cliente->nombres . ' ' .
                    $credito->cliente->apellidos
                ),
                'saldo_pendiente' => $saldoPendiente,
                'estado' => $this->cuotaService->determinarEstadoCredito(
                    $credito->cuotas,
                    now()->toDateString()
                ),
            ];
        });

        return response()->json($resultado);
    }

    public function show(int $id): JsonResponse
    {
        $credito = Credito::with([
            'cliente',
            'cuotas',
            'pagos.aplicaciones.cuota',
        ])->findOrFail($id);

        $saldoPendiente = (int) $credito->cuotas->sum('saldo_pendiente');

        $cuotas = $credito->cuotas->map(function ($cuota) {
            return [
                'numero' => $cuota->numero_cuota,
                'fecha_vencimiento' => $cuota->fecha_vencimiento->toDateString(),
                'valor' => (int) $cuota->valor_cuota,
                'valor_pagado' => (int) $cuota->valor_cuota -
                    (int) $cuota->saldo_pendiente,
                'saldo_pendiente' => (int) $cuota->saldo_pendiente,
                'estado' => $cuota->estado,
            ];
        });

        return response()->json([
            'id' => $credito->id,
            'cliente' => [
                'cedula' => $credito->cliente->cedula,
                'nombres' => $credito->cliente->nombres,
                'apellidos' => $credito->cliente->apellidos,
            ],
            'valor_equipo' => (int) $credito->valor_equipo,
            'cuota_inicial' => (int) $credito->cuota_inicial,
            'total_credito' => (int) $credito->total_credito,
            'saldo_pendiente' => $saldoPendiente,
            'estado' => $this->cuotaService->determinarEstadoCredito(
                $credito->cuotas,
                now()->toDateString()
            ),
            'cuotas' => $cuotas,
            'pagos' => $credito->pagos,
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $datos = $request->validate([
            'cliente.cedula' => [
                'required',
                'string',
                'regex:/^[0-9]{6,10}$/',
            ],
            'cliente.nombres' => ['required', 'string', 'max:255'],
            'cliente.apellidos' => ['required', 'string', 'max:255'],
            'cliente.telefono' => ['nullable', 'string', 'max:20'],
            'cliente.correo_electronico' => [
                'nullable',
                'email',
                'max:255',
            ],
            'cliente.direccion' => ['nullable', 'string', 'max:255'],
            'credito.valor_equipo' => ['required', 'integer', 'min:1'],
            'credito.cuota_inicial' => ['required', 'integer', 'min:1'],
            'credito.numero_cuotas' => ['required', 'integer', 'between:1,12'],
            'credito.fecha_credito' => ['required', 'date_format:Y-m-d'],
        ]);

        try {
            $credito = $this->creditoService->crearCredito($datos);

            return response()->json([
                'mensaje' => 'Crédito creado correctamente.',
                'credito' => $credito,
            ], 201);

        } catch (InvalidArgumentException $exception) {
            return response()->json([
                'mensaje' => $exception->getMessage(),
            ], 422);
        }
    }
}
