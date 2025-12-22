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
        Schema::create('items', function (Blueprint $table) {
            $table->id();
            $table->string('codigo')->unique();
            $table->string('nombre');
            $table->string('categoria');
            $table->string('modelo');
            $table->string('marca');
            $table->string('serie')->unique();
            $table->string('descripcion');
            $table->float('precio');
            $table->integer('cantidad');
            $table->foreignId('unidad_medida_id')->nullable()->constrained('unidad_medida')->onDelete('set null');
            $table->boolean('estado');
            $table->foreignId('bodegas_id')->nullable()->constrained('bodegas')->onDelete('set null');
            $table->foreignId('id_auditoria')->nullable()->constrained('users')->onDelete('set null');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('items');
    }
};
