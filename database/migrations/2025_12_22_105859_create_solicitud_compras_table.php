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
        Schema::create('solicitud_compras', function (Blueprint $table) {
            $table->id();
            $table->string('codigo')->unique()->nullable();
            $table->foreignId('user_id')->constrained('users')->onDelete('restrict');
            $table->foreignId('item_id')->constrained('items')->onDelete('restrict');
            $table->integer('cantidad');
            $table->date('fecha_solicitud');
            $table->text('descripcion')->nullable(); // Justificación del solicitante
            $table->text('observacion_revision')->nullable(); // Razón del rechazo/aprobación
            $table->enum('estado', ['Pendiente', 'Aprobado', 'Rechazado'])->default('Pendiente');
            $table->integer('estado_impresion')->default(0);
            $table->timestamps();
        });

        // Tabla Histórica (Auditoría)
        Schema::create('historial_solicitudes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('solicitud_id')->constrained('solicitud_compras')->onDelete('cascade');
            $table->string('estado');
            $table->text('observacion')->nullable();
            $table->foreignId('responsable_id')->constrained('users');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('solicitud_compras');
        Schema::dropIfExists('historial_solicitudes');
    }
};
