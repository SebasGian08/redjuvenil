<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('persona_ministerio', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('persona_id');
            $table->unsignedBigInteger('ministerio_id');
            $table->date('fecha_inicio');
            $table->date('fecha_fin')->nullable();
            $table->tinyInteger('estado')->default(1);
            $table->string('observaciones', 250)->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index('persona_id', 'idx_persona_ministerio_persona');
            $table->index('ministerio_id', 'idx_persona_ministerio_ministerio');
            $table->foreign('ministerio_id', 'fk_persona_ministerio_ministerio')->references('id')->on('ministerios');
            $table->foreign('persona_id', 'fk_persona_ministerio_persona')->references('id')->on('personas');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('persona_ministerio');
    }
};
