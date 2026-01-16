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
        Schema::create('companias', function (Blueprint $table) {

            $table->id();

            $table->string('nombre');
            $table->string('ruc', 13)->unique();
            $table->string('direccion')->nullable();
            $table->string('correo')->nullable();
            $table->string('logo')->nullable();
            $table->boolean('estado')->default(1);
            $table->unsignedBigInteger('auditoria_id')->nullable();

            $table->timestamps();

            $table->foreign('auditoria_id')->references('id')->on('users')->onDelete('set null');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('companias');
    }
};
