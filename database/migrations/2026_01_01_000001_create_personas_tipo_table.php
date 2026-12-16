<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('personas_tipo', function (Blueprint $table) {
            $table->id();
            $table->string('nombre', 50)->unique('uk_personas_tipo_nombre');
            $table->string('descripcion', 200)->nullable();
            $table->tinyInteger('estado')->default(1);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('personas_tipo');
    }
};
