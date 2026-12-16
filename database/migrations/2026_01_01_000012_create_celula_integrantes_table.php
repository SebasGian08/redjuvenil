<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('celula_integrantes', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('persona_id');
            $table->unsignedBigInteger('celula_id');
            $table->date('fecha_inicio');
            $table->date('fecha_fin')->nullable();
            $table->tinyInteger('estado')->default(1);
            $table->string('observaciones', 250)->nullable();
            $table->timestamp('created_at')->useCurrent();
            $table->timestamp('updated_at')->nullable()->useCurrentOnUpdate();

            $table->index('persona_id', 'idx_celula_integrantes_persona');
            $table->index('celula_id', 'idx_celula_integrantes_celula');
            $table->index('estado', 'idx_celula_integrantes_estado');
            $table->foreign('celula_id', 'fk_celula_integrantes_celula')->references('id')->on('celulas');
            $table->foreign('persona_id', 'fk_celula_integrantes_persona')->references('id')->on('personas');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('celula_integrantes');
    }
};
