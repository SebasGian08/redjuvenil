<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Datos que pide el censo y que la tabla personas aún no tenía.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('personas', function (Blueprint $table) {
            $table->string('distrito', 80)->nullable()->after('direccion');
            $table->string('grado_instruccion', 30)->nullable()->after('distrito');
            $table->string('profesion', 100)->nullable()->after('grado_instruccion');
            $table->string('emergencia_nombre', 150)->nullable()->after('profesion')->comment('En caso de emergencia llamar a');
            $table->string('emergencia_celular', 30)->nullable()->after('emergencia_nombre');
        });
    }

    public function down(): void
    {
        Schema::table('personas', function (Blueprint $table) {
            $table->dropColumn(['distrito', 'grado_instruccion', 'profesion', 'emergencia_nombre', 'emergencia_celular']);
        });
    }
};
