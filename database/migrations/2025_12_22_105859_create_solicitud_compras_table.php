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
        // 1. Cabecera de la Solicitud (Maestro)
        Schema::create('solicitud_compras', function (Blueprint $table) {
            $table->id();
            $table->string('codigo')->unique()->nullable();
            $table->foreignId('user_id')->constrained('users');
            $table->date('fecha_solicitud');
            $table->text('descripcion')->nullable();
            $table->text('observacion_revision')->nullable();
            $table->enum('estado', ['Pendiente', 'Aprobado', 'Rechazado', 'Recibido'])->default('Pendiente');
            $table->integer('estado_impresion')->default(0);
            $table->timestamps();
        });

        // 2. Detalles de la Solicitud (Los productos)
        Schema::create('solicitud_compra_detalles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('solicitud_id')->constrained('solicitud_compras')->onDelete('cascade');
            $table->foreignId('item_id')->constrained('items');
            $table->integer('cantidad');
            $table->timestamps();
        });

        // 3. Historial (Se mantiene igual, apunta a la cabecera)
        Schema::create('solicitud_compra_historial', function (Blueprint $table) {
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
