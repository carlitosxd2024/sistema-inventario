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
        Schema::table('compra_cotizaciones', function (Blueprint $table) {

            $table->dropColumn(['ruc_proveedor', 'nombre_proveedor']);

            $table->foreignId('proveedor_id')
                ->after('item_id')
                ->nullable()
                ->constrained('proveedors')
                ->onDelete('set null');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('compra_cotizaciones', function (Blueprint $table) {

            $table->dropForeign(['proveedor_id']);
            $table->dropColumn('proveedor_id');
            $table->string('ruc_proveedor')->nullable();
            $table->string('nombre_proveedor')->nullable();
            
        });
    }
};
