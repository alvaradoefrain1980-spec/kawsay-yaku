<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('configuracion_junta', function (Blueprint $table) {
            $table->id();
            $table->string('nombre_junta');
            $table->string('ruc', 13);
            $table->string('direccion');
            $table->string('banco_nombre');
            $table->string('tipo_cuenta');
            $table->string('numero_cuenta');
            $table->string('titular_cuenta');
            $table->string('correo_contacto');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('configuracion_junta');
    }
};
