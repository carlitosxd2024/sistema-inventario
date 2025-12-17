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
        Schema::create('percha_cajons', function (Blueprint $table) {

            $table->id();
            $table->foreignId('percha_fila_id')->constrained('percha_filas')->onDelete('cascade');
            $table->integer('fila_numero');
            $table->string('nombre_cajon', 100);
            $table->integer('numero_subdivisiones')->default(1);
            $table->json('nombres_subdivisiones')->nullable();
            $table->boolean('estado')->default(true);
            $table->foreignId('id_auditoria')->nullable()->constrained('users')->onDelete('set null');
            $table->timestamps();

            // REGLA: No puede haber dos cajones con el mismo NOMBRE en la misma FILA de la misma SUB-UBICACIÓN
            $table->unique(['percha_fila_id', 'fila_numero', 'nombre_cajon'], 'cajon_nombre_unico_por_fila');

        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('percha_cajons');
    }
};
