<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('celula_responsables', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('celula_id');
            $table->unsignedBigInteger('persona_id');
            // LIDER se muestra como "Tutor" en pantalla
            $table->enum('cargo', ['LIDER', 'TIMONEO']);
            $table->unsignedTinyInteger('numero')->comment('Orden dentro del cargo (cantidad libre)');
            $table->date('fecha_inicio');
            $table->date('fecha_fin')->nullable();
            $table->tinyInteger('estado')->default(1);
            $table->string('observaciones', 250)->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index('persona_id', 'idx_celula_responsables_persona');
            $table->index('celula_id', 'idx_celula_responsables_celula');
            $table->foreign('celula_id', 'fk_celula_responsables_celula')->references('id')->on('celulas');
            $table->foreign('persona_id', 'fk_celula_responsables_persona')->references('id')->on('personas');
        });

        DB::statement('ALTER TABLE celula_responsables ADD CONSTRAINT chk_celula_responsables_numero CHECK (numero >= 1)');
    }

    public function down(): void
    {
        Schema::dropIfExists('celula_responsables');
    }
};
