<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('celulas', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('ministerio_id');
            $table->string('codigo', 30)->unique('uk_celulas_codigo');
            $table->string('nombre', 100);
            $table->string('descripcion', 250)->nullable();
            $table->string('direccion', 250)->nullable();
            $table->string('dia_reunion', 20)->nullable();
            $table->time('hora_reunion')->nullable();
            $table->date('fecha_inicio')->nullable();
            $table->date('fecha_fin')->nullable();
            $table->tinyInteger('estado')->default(1);
            $table->timestamp('created_at')->useCurrent();
            $table->timestamp('updated_at')->nullable()->useCurrentOnUpdate();
            $table->timestamp('deleted_at')->nullable();

            $table->index('ministerio_id', 'idx_celulas_ministerio');
            $table->foreign('ministerio_id', 'fk_celulas_ministerio')->references('id')->on('ministerios');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('celulas');
    }
};
