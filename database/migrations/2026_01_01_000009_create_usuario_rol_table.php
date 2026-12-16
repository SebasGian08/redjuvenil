<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('usuario_rol', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('usuario_id');
            $table->unsignedBigInteger('rol_id');
            $table->timestamp('created_at')->useCurrent();

            $table->unique(['usuario_id', 'rol_id'], 'uk_usuario_rol');
            $table->index('rol_id', 'fk_usuario_rol_rol');
            $table->foreign('rol_id', 'fk_usuario_rol_rol')->references('id')->on('roles');
            $table->foreign('usuario_id', 'fk_usuario_rol_usuario')->references('id')->on('usuarios');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('usuario_rol');
    }
};
