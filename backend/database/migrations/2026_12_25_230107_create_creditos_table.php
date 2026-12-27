
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('creditos', function (Blueprint $table) {
            $table->id();

            $table->foreignId('cliente_id')
                ->constrained('clientes')
                ->onDelete('restrict');

            $table->unsignedBigInteger('valor_equipo');
            $table->unsignedBigInteger('cuota_inicial');
            $table->unsignedBigInteger('monto_financiado');
            $table->decimal('tasa_interes_mensual', 5, 2);
            $table->unsignedTinyInteger('numero_cuotas');
            $table->unsignedBigInteger('total_credito');
            $table->date('fecha_credito');

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('creditos');
    }
};
