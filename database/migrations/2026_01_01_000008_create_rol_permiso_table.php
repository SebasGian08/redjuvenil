<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('rol_permiso', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('rol_id');
            $table->unsignedBigInteger('permiso_id');
            $table->timestamp('created_at')->useCurrent();

            $table->unique(['rol_id', 'permiso_id'], 'uk_rol_permiso');
            $table->index('permiso_id', 'fk_rol_permiso_permiso');
            $table->foreign('permiso_id', 'fk_rol_permiso_permiso')->references('id')->on('permisos');
            $table->foreign('rol_id', 'fk_rol_permiso_rol')->references('id')->on('roles');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('rol_permiso');
    }
};
