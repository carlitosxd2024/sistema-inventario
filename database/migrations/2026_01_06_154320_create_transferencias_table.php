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

            // Usuario que solicita y autoriza
            $table->foreignId('usuario_solicitante_id')->constrained('users');
            $table->foreignId('usuario_autoriza_id')->nullable()->constrained('users');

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

            // Estado y observaciones
            $table->enum('estado', ['pendiente', 'aprobada', 'rechazada', 'completada', 'cancelada'])
                ->default('pendiente');
            $table->text('observaciones')->nullable();
            $table->text('motivo_rechazo')->nullable();

            // Fechas importantes
            $table->timestamp('fecha_solicitud');
            $table->timestamp('fecha_autorizacion')->nullable();
            $table->timestamp('fecha_completada')->nullable();

            $table->boolean('estado_activo')->default(true);
            $table->timestamps();

            // Índices para optimización
            $table->index('codigo_transferencia');
            $table->index('estado');
            $table->index(['bodega_origen_id', 'bodega_destino_id']);
            $table->index('fecha_solicitud');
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