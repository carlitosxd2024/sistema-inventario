<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('reporte_movimientos_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('item_id')->constrained('items')->onDelete('cascade');
            $table->string('tipo_movimiento'); // ENTRADA, SALIDA, TRANSFERENCIA, AJUSTE
            $table->string('documento_referencia')->nullable(); // Código de solicitud/transferencia
            $table->foreignId('bodega_origen_id')->nullable()->constrained('bodegas');
            $table->foreignId('bodega_destino_id')->nullable()->constrained('bodegas');
            $table->decimal('cantidad', 10, 2);
            $table->decimal('stock_anterior', 10, 2);
            $table->decimal('stock_nuevo', 10, 2);
            $table->foreignId('user_id')->constrained('users');
            $table->text('observaciones')->nullable();
            $table->timestamp('fecha_movimiento');
            $table->timestamps();

            $table->index(['item_id', 'fecha_movimiento']);
            $table->index('tipo_movimiento');
            $table->index('user_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reporte_movimientos_items');
    }
};