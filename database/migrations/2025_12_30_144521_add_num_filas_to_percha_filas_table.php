<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('percha_filas', function (Blueprint $table) {
            $table->integer('num_filas')
                ->default(0)
                ->after('nombre');
        });
    }

    public function down(): void
    {
        Schema::table('percha_filas', function (Blueprint $table) {
            $table->dropColumn('num_filas');
        });
    }
};

