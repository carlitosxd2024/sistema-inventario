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
        Schema::create('percha_filas', function (Blueprint $table) {

            $table->id();

            $table->foreignId('ubicacion_id')->constrained('ubicacions')->onDelete('cascade');
            $table->string('nombre', 100); 
            $table->text('descripcion')->nullable();
            $table->unsignedSmallInteger('fila_inicio');
            $table->unsignedSmallInteger('fila_fin');
            $table->boolean('estado')->default(true);
            $table->foreignId('id_auditoria')->nullable()->constrained('users')->onDelete('set null');

            $table->timestamps();

            $table->unique(['ubicacion_id', 'nombre']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('percha_filas');
    }
};
