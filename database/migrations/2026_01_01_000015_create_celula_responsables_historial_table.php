<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('celula_responsables_historial', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('celula_id');
            $table->unsignedBigInteger('persona_id');
            $table->enum('cargo', ['LIDER', 'TIMONEO']);
            $table->unsignedTinyInteger('numero');
            $table->date('fecha_inicio');
            $table->date('fecha_fin')->nullable();
            $table->string('motivo', 250)->nullable();
            $table->unsignedBigInteger('usuario_registro_id')->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index('celula_id', 'idx_responsables_historial_celula');
            $table->index('persona_id', 'idx_responsables_historial_persona');
            $table->foreign('celula_id', 'fk_responsables_historial_celula')->references('id')->on('celulas');
            $table->foreign('persona_id', 'fk_responsables_historial_persona')->references('id')->on('personas');
            $table->foreign('usuario_registro_id', 'fk_responsables_historial_usuario')->references('id')->on('usuarios');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('celula_responsables_historial');
    }
};
