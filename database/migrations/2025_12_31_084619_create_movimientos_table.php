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
        Schema::create('movimientos', function (Blueprint $table) {
            $table->id();

            // Relaciones
            $table->foreignId('inventario_id')->constrained('inventarios')->onDelete('cascade');
            $table->foreignId('item_id')->constrained('items')->onDelete('cascade');
            $table->foreignId('usuario_id')->constrained('users')->onDelete('cascade');

            // Ubicación origen
            $table->foreignId('bodega_origen_id')->nullable()->constrained('bodegas')->onDelete('set null');
            $table->foreignId('ubicacion_origen_id')->nullable()->constrained('ubicacions')->onDelete('set null');
            $table->foreignId('subdivision_percha_origen_id')->nullable()->constrained('percha_filas')->onDelete('set null');
            $table->unsignedBigInteger('fila_origen_id')->nullable();
            $table->foreignId('cajon_origen_id')->nullable()->constrained('percha_cajons')->onDelete('set null');
            $table->string('subdivision_origen')->nullable();

            // Ubicación destino
            $table->foreignId('bodega_destino_id')->nullable()->constrained('bodegas')->onDelete('set null');
            $table->foreignId('ubicacion_destino_id')->nullable()->constrained('ubicacions')->onDelete('set null');
            $table->foreignId('subdivision_percha_destino_id')->nullable()->constrained('percha_filas')->onDelete('set null');
            $table->unsignedBigInteger('fila_destino_id')->nullable();
            $table->foreignId('cajon_destino_id')->nullable()->constrained('percha_cajons')->onDelete('set null');
            $table->string('subdivision_destino')->nullable();

            // Información adicional
            $table->integer('cantidad')->default(0);
            $table->text('observaciones')->nullable();
            $table->enum('tipo_movimiento', ['reubicacion', 'entrada', 'salida', 'ajuste'])->default('reubicacion');

            $table->timestamps();

            // Índices para mejorar el rendimiento
            $table->index('inventario_id');
            $table->index('item_id');
            $table->index('usuario_id');
            $table->index('created_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('movimientos');
    }
};