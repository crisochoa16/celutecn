
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pagos', function (Blueprint $table) {
            $table->id();

            $table->foreignId('credito_id')
                ->constrained('creditos')
                ->onDelete('restrict');

            $table->string('referencia', 100)->unique();
            $table->unsignedBigInteger('monto');
            $table->date('fecha_pago');
            $table->enum('tipo', ['inicial', 'abono']);

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pagos');
    }
};
