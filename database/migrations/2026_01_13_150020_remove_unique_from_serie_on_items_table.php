<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('items', function (Blueprint $table) {
            // Quitar UNIQUE
            $table->dropUnique('items_serie_unique');

         
            $table->string('serie')->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('items', function (Blueprint $table) {
            // Volver a crear UNIQUE
            $table->unique('serie', 'items_serie_unique');

            // Mantener nullable (o cámbialo si quieres)
            $table->string('serie')->nullable()->change();
        });
    }
};
