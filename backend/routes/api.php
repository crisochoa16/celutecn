<?php

use App\Http\Controllers\CreditoController;
use App\Http\Controllers\PagoController;
use Illuminate\Support\Facades\Route;

Route::get('/prueba', function () {
    return response()->json([
        'mensaje' => 'API de Celutecn funcionando correctamente'
    ]);
});

// Crear un crédito.
Route::post('/creditos', [CreditoController::class, 'store']);

// Registrar un abono.
Route::post('/pagos/abonos', [PagoController::class, 'registrarAbono']);

Route::get('/creditos', [CreditoController::class, 'index']);
Route::get('/creditos/{id}', [CreditoController::class, 'show']);
