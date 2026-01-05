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
        Schema::create('solicitud_suministros', function (Blueprint $table) {
            $table->id();
            $table->string('codigo')->unique()->nullable();
            $table->foreignId('user_id')->constrained('users');
            $table->foreignId('responsable_id')->nullable()->constrained('users');
            $table->date('fecha_solicitud');
            $table->text('descripcion')->nullable();
            $table->text('observacion_despacho')->nullable();
            $table->enum('estado', ['Pendiente', 'Aprobado', 'Despachado'])->default('Pendiente');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('solicitud_suministros');
    }
};
