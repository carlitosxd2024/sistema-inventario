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
        Schema::table('items', function (Blueprint $table) {
            $table->foreignId('categoria_id')->nullable()->after('estado')->constrained('categorias')->onDelete('restrict');
            $table->foreignId('marca_id')->nullable()->after('modelo')->constrained('marcas')->onDelete('restrict');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('items', function (Blueprint $table) {
             $table->dropForeign(['categoria_id']);
            $table->dropForeign(['marca_id']);
            
            // Eliminar las columnas
            $table->dropColumn(['categoria_id', 'marca_id']);
        });
    }
};
