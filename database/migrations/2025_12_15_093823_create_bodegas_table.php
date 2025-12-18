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
        Schema::create('bodegas', function (Blueprint $table) {

            $table->id();
            $table->string('nombre')->unique();
            $table->string('direccion')->nullable();
            $table->integer('numero_perchas')->default(0);
            $table->integer('numero_zonas')->default(0);
            $table->boolean('estado')->default(1);
            $table->foreignId('id_auditoria')->nullable()->constrained('users')->onDelete('set null');
            $table->timestamps();

            $table->unique(['nombre', 'direccion']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('bodegas');
    }
};
