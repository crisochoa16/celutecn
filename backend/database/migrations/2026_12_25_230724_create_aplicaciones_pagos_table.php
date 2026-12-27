
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('aplicaciones_pagos', function (Blueprint $table) {
            $table->id();

            $table->foreignId('pago_id')
                ->constrained('pagos')
                ->onDelete('restrict');

            $table->foreignId('cuota_id')
                ->constrained('cuotas')
                ->onDelete('restrict');

            $table->unsignedBigInteger('monto_aplicado');

            $table->unique(['pago_id', 'cuota_id']);

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('aplicaciones_pagos');
    }
};
