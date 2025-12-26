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
        Schema::table('inventarios', function (Blueprint $table) {
            $table->foreignId('cajon_id')
                ->nullable()
                ->constrained('percha_cajons')
                ->onDelete('set null');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('invtentarios', function (Blueprint $table) {
            $table->dropForeign(['cajon_id']);
            $table->dropColumn('cajon_id');
        });
    }
};
