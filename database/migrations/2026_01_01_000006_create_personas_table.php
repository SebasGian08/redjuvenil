<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('personas', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('tipo_persona_id');
            $table->string('nombres', 100);
            $table->string('apellido_paterno', 80)->nullable();
            $table->string('apellido_materno', 80)->nullable();
            $table->string('documento_tipo', 20)->nullable();
            $table->string('documento_numero', 30)->nullable();
            $table->date('fecha_nacimiento')->nullable();
            $table->enum('sexo', ['M', 'F', 'OTRO'])->nullable();
            $table->string('telefono', 30)->nullable();
            $table->string('celular', 30)->nullable();
            $table->string('email', 150)->nullable();
            $table->string('direccion', 250)->nullable();
            $table->date('fecha_conversion')->nullable();
            $table->date('fecha_bautismo')->nullable();
            $table->text('observaciones')->nullable();
            $table->tinyInteger('estado')->default(1);
            $table->timestamp('created_at')->useCurrent();
            $table->timestamp('updated_at')->nullable()->useCurrentOnUpdate();
            $table->timestamp('deleted_at')->nullable();

            $table->index(['nombres', 'apellido_paterno'], 'idx_personas_nombres');
            $table->index(['documento_tipo', 'documento_numero'], 'idx_personas_documento');
            $table->index('tipo_persona_id', 'idx_personas_tipo');
            $table->foreign('tipo_persona_id', 'fk_personas_tipo')->references('id')->on('personas_tipo');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('personas');
    }
};
