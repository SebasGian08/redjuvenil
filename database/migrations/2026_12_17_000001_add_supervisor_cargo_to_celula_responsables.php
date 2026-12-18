<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** Agrega el cargo SUPERVISOR a los responsables de célula (y a su historial). */
return new class extends Migration
{
    public function up(): void
    {
        DB::statement("ALTER TABLE celula_responsables MODIFY cargo ENUM('SUPERVISOR', 'LIDER', 'TIMONEO') NOT NULL");
        DB::statement("ALTER TABLE celula_responsables_historial MODIFY cargo ENUM('SUPERVISOR', 'LIDER', 'TIMONEO') NOT NULL");
    }

    public function down(): void
    {
        DB::statement("ALTER TABLE celula_responsables MODIFY cargo ENUM('LIDER', 'TIMONEO') NOT NULL");
        DB::statement("ALTER TABLE celula_responsables_historial MODIFY cargo ENUM('LIDER', 'TIMONEO') NOT NULL");
    }
};
