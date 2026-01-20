<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('inventarios', function (Blueprint $table) {
            // Agregar campo stock_total después de stock_devolucion
            $table->integer('stock_total')->default(0)->after('stock_devolucion');
        });

        // Actualizar todos los registros existentes: stock_total = stock + stock_devolucion
        DB::statement('UPDATE inventarios SET stock_total = stock + COALESCE(stock_devolucion, 0)');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('inventarios', function (Blueprint $table) {
            $table->dropColumn('stock_total');
        });
    }
};