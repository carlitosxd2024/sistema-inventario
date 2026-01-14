<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up()
    {
        Schema::create('movimientos_items', function (Blueprint $table) {
            $table->id();

            // Relaciones
            $table->foreignId('item_id')->constrained('items');
            $table->foreignId('bodega_id')->constrained('bodegas');
            $table->foreignId('usuario_id')->constrained('users');

            // Tipo de documento
            $table->enum('tipo_documento', ['REQC', 'REQI', 'TEMP'])->comment('REQC=Compra, REQI=Suministro, TEMP=Temporal');
            $table->string('numero_documento', 50);

            // IDs relacionados según tipo
            $table->unsignedBigInteger('documento_id')->nullable()->comment('ID del documento origen');

            // Tipo de movimiento
            $table->enum('tipo_movimiento', ['ENTRADA', 'SALIDA', 'TRANSFERENCIA_INTERNA', 'TRANSFERENCIA_BODEGA']);

            // Cantidades
            $table->decimal('cantidad', 10, 2);
            $table->decimal('precio_unitario', 10, 2)->nullable();
            $table->decimal('subtotal', 10, 2)->nullable();

            // Stock después del movimiento
            $table->decimal('stock_anterior', 10, 2)->nullable();
            $table->decimal('stock_actual', 10, 2)->nullable();

            // Información adicional
            $table->string('departamento', 100)->nullable();
            $table->string('categoria', 100)->nullable();
            $table->string('marca', 100)->nullable();
            $table->text('observaciones')->nullable();

            // Fecha del movimiento
            $table->timestamp('fecha_movimiento');

            $table->timestamps();

            // Índices para mejorar consultas
            $table->index(['item_id', 'bodega_id']);
            $table->index(['tipo_documento', 'numero_documento']);
            $table->index('fecha_movimiento');
            $table->index('tipo_movimiento');
        });
    }

    public function down()
    {
        Schema::dropIfExists('movimientos_items');
    }
};