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
        Schema::table('solicitud_compras', function (Blueprint $table) {
            $table->foreignId('compania_id')->nullable()->after('user_id')->constrained('companias');
        });
    }

    public function down(): void
    {
        Schema::table('solicitud_compras', function (Blueprint $table) {
            $table->dropForeign(['compania_id']);
            $table->dropColumn('compania_id');
        });
    }
};
