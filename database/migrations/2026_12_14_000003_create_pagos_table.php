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
        Schema::create('pagos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('planilla_id')->constrained('planillas')->cascadeOnDelete();
            $table->enum('metodo_pago', ['Transferencia', 'Deposito', 'Efectivo']);
            $table->string('numero_referencia', 100)->nullable()->unique();
            $table->string('banco_origen', 100)->nullable();
            $table->string('comprobante_path')->nullable();
            $table->enum('estado_validacion', ['En verificación', 'Aprobado', 'Rechazado'])->default('En verificación');
            $table->text('observacion_admin')->nullable();
            $table->foreignId('validado_por')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('fecha_pago');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('pagos');
    }
};
