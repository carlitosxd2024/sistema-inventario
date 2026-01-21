<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /**
     * Run the migrations.
     */
    public function up()
    {
        Schema::create('compra_cotizaciones', function (Blueprint $table) {

            $table->id();

            $table->foreignId('solicitud_id')->constrained('solicitud_compras');
            $table->foreignId('item_id')->constrained('items');
            $table->string('ruc_proveedor', 13)->nullable();
            $table->string('nombre_proveedor')->nullable();
            $table->integer('cantidad_comprada');
            $table->decimal('precio_unitario', 12, 4)->default(0);
            $table->decimal('valor_total', 12, 4)->default(0);
            $table->foreignId('auditoria_id')->constrained('users');
            
            $table->timestamps();

        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('compra_cotizacions');
    }
};
