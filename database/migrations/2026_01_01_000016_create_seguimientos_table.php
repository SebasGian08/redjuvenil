<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('seguimientos', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('celula_id');
            $table->unsignedBigInteger('persona_id')->comment('Integrante al que se le hizo el seguimiento');
            $table->unsignedBigInteger('tipo_contacto_id');
            $table->date('fecha_contacto');
            $table->text('detalle');
            $table->text('oracion')->nullable()->comment('Petición de oración');
            $table->unsignedBigInteger('responsable_persona_id')->nullable()->comment('Tutor o timoneo que hizo el contacto');
            $table->unsignedBigInteger('usuario_registro_id')->nullable();
            $table->timestamp('created_at')->useCurrent();
            $table->timestamp('updated_at')->nullable()->useCurrentOnUpdate();

            $table->index(['celula_id', 'fecha_contacto'], 'idx_seguimientos_celula_fecha');
            $table->index(['persona_id', 'fecha_contacto'], 'idx_seguimientos_persona_fecha');
            $table->foreign('celula_id', 'fk_seguimientos_celula')->references('id')->on('celulas');
            $table->foreign('persona_id', 'fk_seguimientos_persona')->references('id')->on('personas');
            $table->foreign('responsable_persona_id', 'fk_seguimientos_responsable')->references('id')->on('personas');
            $table->foreign('tipo_contacto_id', 'fk_seguimientos_tipo')->references('id')->on('tipos_contacto');
            $table->foreign('usuario_registro_id', 'fk_seguimientos_usuario')->references('id')->on('usuarios');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('seguimientos');
    }
};
