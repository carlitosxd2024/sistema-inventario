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

            $table->string('ruc_proveedor', 13)->nullable()->after('precio');
            $table->string('nombre_proveedor')->nullable()->after('ruc_proveedor');
            
        });
    }

    public function down(): void
    {
        Schema::table('items', function (Blueprint $table) {
            $table->dropColumn(['ruc_proveedor', 'nombre_proveedor']);
        });
    }
};
