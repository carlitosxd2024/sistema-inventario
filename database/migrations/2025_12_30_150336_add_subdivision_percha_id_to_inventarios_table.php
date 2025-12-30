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
        // Verificar si la columna ya existe antes de agregarla
        if (!Schema::hasColumn('inventarios', 'subdivision_percha_id')) {
            Schema::table('inventarios', function (Blueprint $table) {
                $table->unsignedBigInteger('subdivision_percha_id')->nullable()->after('ubicacion_id');

                // Agregar foreign key si es necesario
                $table->foreign('subdivision_percha_id')
                    ->references('id')
                    ->on('percha_filas')
                    ->onDelete('set null');
            });
        }

        // Verificar si num_filas existe en percha_filas
        if (!Schema::hasColumn('percha_filas', 'num_filas')) {
            Schema::table('percha_filas', function (Blueprint $table) {
                $table->integer('num_filas')->default(0)->after('nombre');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasColumn('inventarios', 'subdivision_percha_id')) {
            Schema::table('inventarios', function (Blueprint $table) {
                $table->dropForeign(['subdivision_percha_id']);
                $table->dropColumn('subdivision_percha_id');
            });
        }

        if (Schema::hasColumn('percha_filas', 'num_filas')) {
            Schema::table('percha_filas', function (Blueprint $table) {
                $table->dropColumn('num_filas');
            });
        }
    }
};