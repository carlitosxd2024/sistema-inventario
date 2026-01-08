<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {

    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('transferencias', function (Blueprint $table) {
            $table->id();

            $table->string('codigo_transferencia', 50)->unique();

            // Auditoría (no visible en tabla)
            $table->foreignId('id_auditoria')->constrained('users');

            // Item a transferir
            $table->foreignId('item_id')->constrained('items');
            $table->integer('cantidad');

            // BODEGA ORIGEN
            $table->foreignId('bodega_origen_id')->constrained('bodegas');
            $table->foreignId('ubicacion_origen_id')->nullable()->constrained('ubicacions');
            $table->foreignId('subdivision_percha_origen_id')->nullable()->constrained('percha_filas');
            $table->unsignedBigInteger('fila_origen_id')->nullable();
            $table->foreignId('cajon_origen_id')->nullable()->constrained('percha_cajons');
            $table->string('subdivision_origen', 50)->nullable();

            // BODEGA DESTINO
            $table->foreignId('bodega_destino_id')->constrained('bodegas');
            $table->foreignId('ubicacion_destino_id')->nullable()->constrained('ubicacions');
            $table->foreignId('subdivision_percha_destino_id')->nullable()->constrained('percha_filas');
            $table->unsignedBigInteger('fila_destino_id')->nullable();
            $table->foreignId('cajon_destino_id')->nullable()->constrained('percha_cajons');
            $table->string('subdivision_destino', 50)->nullable();

            // Fecha de la transferencia
            $table->timestamp('fecha_transferencia');

            // Estado: NULL por defecto
            $table->boolean('estado')->nullable()->default(null);

            $table->timestamps();

            // Índices para optimización
            $table->index('codigo_transferencia');
            $table->index(['bodega_origen_id', 'bodega_destino_id']);
            $table->index('fecha_transferencia');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('transferencias');
    }
};
