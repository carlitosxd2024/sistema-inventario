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
        Schema::create('ubicacions', function (Blueprint $table) {

            $table->id();

            // Relación con la Bodega
            $table->foreignId('bodega_id')->constrained('bodegas')->onDelete('cascade');

            $table->string('nombre_principal', 100);
            $table->text('descripcion')->nullable();

            $table->enum('tipo', ['percha', 'zona']);

            // Capacidad Máxima (Solo relevante si es 'percha' = N° de Filas)
            $table->unsignedSmallInteger('capacidad_maxima')->default(0);

            $table->boolean('estado')->default(true);

            $table->foreignId('id_auditoria')->nullable()->constrained('users')->onDelete('set null');

            $table->timestamps();

            $table->unique(['bodega_id', 'nombre_principal', 'tipo'], 'ubicacion_unique_per_bodega');

        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('ubicacions');
    }
};
