<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('celula_historial', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('persona_id');
            $table->unsignedBigInteger('celula_anterior_id')->nullable();
            $table->unsignedBigInteger('celula_nueva_id')->nullable();
            $table->enum('tipo_accion', ['INGRESO', 'TRASLADO', 'RETIRO', 'REINGRESO']);
            $table->date('fecha_movimiento');
            $table->string('motivo', 250)->nullable();
            $table->unsignedBigInteger('usuario_registro_id')->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index('persona_id', 'idx_celula_historial_persona');
            $table->index('fecha_movimiento', 'idx_celula_historial_fecha');
            $table->foreign('celula_anterior_id', 'fk_celula_historial_anterior')->references('id')->on('celulas');
            $table->foreign('celula_nueva_id', 'fk_celula_historial_nueva')->references('id')->on('celulas');
            $table->foreign('persona_id', 'fk_celula_historial_persona')->references('id')->on('personas');
            $table->foreign('usuario_registro_id', 'fk_celula_historial_usuario')->references('id')->on('usuarios');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('celula_historial');
    }
};
