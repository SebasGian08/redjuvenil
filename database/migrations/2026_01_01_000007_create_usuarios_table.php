<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('usuarios', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('persona_id')->nullable();
            $table->string('username', 60)->unique('uk_usuarios_username');
            $table->string('email', 150)->nullable()->unique('uk_usuarios_email');
            $table->string('password', 255);
            $table->tinyInteger('estado')->default(1);
            $table->dateTime('ultimo_acceso')->nullable();
            $table->timestamp('created_at')->useCurrent();
            $table->timestamp('updated_at')->nullable()->useCurrentOnUpdate();

            $table->unique('persona_id', 'uk_usuarios_persona');
            $table->foreign('persona_id', 'fk_usuarios_persona')->references('id')->on('personas');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('usuarios');
    }
};
