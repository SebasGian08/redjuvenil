<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Tipo de persona BAUTIZADO. Pasa a este tipo a los bautizados que eran
 * asistente, miembro o visitante; tutores, timoteos, servidores, etc. conservan el suyo.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('personas_tipo')->insertOrIgnore([
            'nombre' => 'BAUTIZADO',
            'descripcion' => 'Persona bautizada (se asigna automáticamente)',
            'estado' => 1,
        ]);

        DB::table('personas')
            ->where('bautizado', 1)
            ->whereIn('tipo_persona_id', DB::table('personas_tipo')->whereIn('nombre', ['ASISTENTE', 'MIEMBRO', 'VISITANTE'])->pluck('id'))
            ->update(['tipo_persona_id' => DB::table('personas_tipo')->where('nombre', 'BAUTIZADO')->value('id')]);
    }

    public function down(): void
    {
        // No se revierte: ya no se sabe qué tipo tenía antes cada persona.
    }
};
