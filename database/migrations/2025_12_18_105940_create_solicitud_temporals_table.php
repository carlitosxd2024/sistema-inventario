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
        Schema::create('solicitud_temporals', function (Blueprint $table) {

            $table->id();
            $table->string('codigo')->unique()->nullable();
            $table->foreignId('user_id')->constrained('users');
            $table->foreignId('bodega_id')->constrained('bodegas');
            $table->date('fecha_inicio');
            $table->date('fecha_fin');
            $table->text('descripcion');
            $table->enum('estado', ['Pendiente', 'Aprobado', 'Finalizado'])->default('Pendiente');
            $table->foreignId('id_auditoria')->nullable()->constrained('users')->onDelete('set null');
            $table->timestamps();

        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('solicitud_temporals');
    }
};
