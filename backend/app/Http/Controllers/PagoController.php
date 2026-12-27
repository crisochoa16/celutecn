<?php

namespace App\Http\Controllers;

use App\Services\PagoService;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use InvalidArgumentException;
use RuntimeException;

class PagoController extends Controller
{
    public function __construct(
        private PagoService $pagoService
    ) {}

    /**
     * Registra un abono y lo distribuye entre las cuotas.
     */
    public function registrarAbono(Request $request): JsonResponse
    {
        $datos = $request->validate([
            'credito_id' => ['required', 'integer', 'min:1'],
            'referencia' => ['required', 'string', 'max:100'],
            'monto' => ['required', 'integer', 'min:1'],
            'fecha_pago' => ['required', 'date_format:Y-m-d'],
        ]);

        try {
            $resultado = $this->pagoService->registrarAbono(
                (int) $datos['credito_id'],
                $datos['referencia'],
                (int) $datos['monto'],
                $datos['fecha_pago']
            );

            return response()->json([
                'mensaje' => $resultado['duplicado']
                    ? 'El pago ya había sido registrado.'
                    : 'Pago registrado correctamente.',
                'duplicado' => $resultado['duplicado'],
                'pago' => $resultado['pago'],
            ], $resultado['duplicado'] ? 200 : 201);

        } catch (ModelNotFoundException $exception) {
            return response()->json([
                'mensaje' => 'El crédito solicitado no existe.',
            ], 404);

        } catch (InvalidArgumentException $exception) {
            return response()->json([
                'mensaje' => $exception->getMessage(),
            ], 422);

        } catch (RuntimeException $exception) {
            if (str_contains(
                $exception->getMessage(),
                'La referencia ya existe'
            )) {
                return response()->json([
                    'mensaje' => $exception->getMessage(),
                ], 409);
            }

            throw $exception;
        }
    }
}
