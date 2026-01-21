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
            $table->integer('cantidad_comprada')->default(0)->after('cantidad');
        });
    }

    public function down(): void
    {
        Schema::table('solicitud_compra_detalles', function (Blueprint $table) {
            $table->dropColumn('cantidad_comprada');
        });
    }
};
