<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Respuestas del formulario público del censo. Pasan a personas recién al aprobarse.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('censo_registros', function (Blueprint $table) {
            $table->id();
            $table->string('nombres', 100);
            $table->string('apellido_paterno', 80);
            $table->string('apellido_materno', 80)->nullable();
            $table->string('celular', 30);
            $table->date('fecha_nacimiento');
            $table->enum('sexo', ['M', 'F']);
            $table->string('direccion', 250);
            $table->string('distrito', 80);
            $table->unsignedBigInteger('ministerio_id')->nullable()->comment('Red a la que dice pertenecer; vacío = ninguna o no sabe');
            $table->tinyInteger('bautizado')->default(0);
            $table->date('fecha_bautismo')->nullable();
            $table->string('grado_instruccion', 30);
            $table->string('profesion', 100)->nullable();
            $table->string('emergencia_nombre', 150);
            $table->string('emergencia_celular', 30);
            $table->enum('estado', ['PENDIENTE', 'APROBADO', 'RECHAZADO'])->default('PENDIENTE');
            $table->string('motivo_rechazo', 250)->nullable();
            $table->unsignedBigInteger('persona_id')->nullable()->comment('Persona creada o actualizada al aprobar');
            $table->unsignedBigInteger('usuario_revision_id')->nullable();
            $table->dateTime('fecha_revision')->nullable();
            $table->timestamp('created_at')->useCurrent();
            $table->timestamp('updated_at')->nullable()->useCurrentOnUpdate();

            $table->index(['estado', 'created_at'], 'idx_censo_estado_fecha');
            $table->foreign('ministerio_id', 'fk_censo_ministerio')->references('id')->on('ministerios');
            $table->foreign('persona_id', 'fk_censo_persona')->references('id')->on('personas');
            $table->foreign('usuario_revision_id', 'fk_censo_usuario')->references('id')->on('usuarios');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('censo_registros');
    }
};
