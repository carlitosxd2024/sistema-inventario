<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('devoluciones', function (Blueprint $table) {
            $table->id();
            $table->string('codigo', 20)->unique()->nullable();
            $table->foreignId('solicitud_suministro_id')->constrained('solicitud_suministros')->onDelete('restrict');
            $table->foreignId('user_id')->constrained('users')->comment('Usuario que realiza la devolución');
            $table->foreignId('responsable_id')->nullable()->constrained('users')->comment('Usuario que autoriza/procesa');
            $table->date('fecha_devolucion');
            $table->string('estado', 30);
            $table->text('observacion')->nullable();
            $table->timestamps();
        });

        Schema::create('devolucion_detalles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('devolucion_id')->constrained('devoluciones')->onDelete('cascade');
            $table->foreignId('item_id')->constrained('items')->onDelete('restrict');
            $table->foreignId('bodega_origen_id')->constrained('bodegas')->comment('Bodega de donde se solicitó');
            $table->integer('cantidad_solicitada')->comment('Cantidad original del REQI');
            $table->integer('cantidad_devuelta')->comment('Cantidad que se devuelve');
            $table->text('motivo');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('devolucion_detalles');
        Schema::dropIfExists('devoluciones');
    }
};