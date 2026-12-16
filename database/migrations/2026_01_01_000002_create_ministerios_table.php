<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ministerios', function (Blueprint $table) {
            $table->id();
            $table->string('codigo', 20)->unique('uk_ministerios_codigo');
            $table->string('nombre', 100)->unique('uk_ministerios_nombre');
            $table->string('descripcion', 250)->nullable();
            $table->tinyInteger('estado')->default(1);
            $table->timestamp('created_at')->useCurrent();
            $table->timestamp('updated_at')->nullable()->useCurrentOnUpdate();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ministerios');
    }
};
