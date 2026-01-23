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
        Schema::table('solicitud_compra_detalles', function (Blueprint $table) {
            // Agregar la columna bodega_id después de item_id
            $table->unsignedBigInteger('bodega_id')->nullable()->after('item_id');

            // Crear la foreign key
            $table->foreign('bodega_id')
                ->references('id')
                ->on('bodegas')
                ->onDelete('set null');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('solicitud_compra_detalles', function (Blueprint $table) {
            // Eliminar foreign key primero
            $table->dropForeign(['bodega_id']);
            // Luego eliminar la columna
            $table->dropColumn('bodega_id');
        });
    }
};