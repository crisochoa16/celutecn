
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cuotas', function (Blueprint $table) {
            $table->id();

            $table->foreignId('credito_id')
                ->constrained('creditos')
                ->onDelete('restrict');

            $table->unsignedTinyInteger('numero_cuota');
            $table->unsignedBigInteger('valor_cuota');
            $table->unsignedBigInteger('saldo_pendiente');
            $table->date('fecha_vencimiento');
            $table->enum('estado', ['pendiente', 'parcial', 'pagada'])
                ->default('pendiente');

            $table->unique(['credito_id', 'numero_cuota']);

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cuotas');
    }
};
