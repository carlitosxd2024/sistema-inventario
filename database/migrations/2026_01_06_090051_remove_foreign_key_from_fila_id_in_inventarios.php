<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('inventarios', function (Blueprint $table) {
            // 1️⃣ Eliminar la foreign key
            $table->dropForeign(['fila_id']);
        });

        Schema::table('inventarios', function (Blueprint $table) {
            // 2️⃣ Modificar la columna
            $table->integer('fila_id')->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('inventarios', function (Blueprint $table) {
            // Revertir: volver a foreign key (si lo necesitas)
            $table->foreign('fila_id')
                ->references('id')
                ->on('percha_filas')
                ->nullOnDelete();
        });
    }
};
