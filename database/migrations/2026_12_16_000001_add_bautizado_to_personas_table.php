<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Indica si la persona está bautizada aunque no se recuerde la fecha.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('personas', function (Blueprint $table) {
            $table->tinyInteger('bautizado')->default(0)->after('fecha_conversion')
                ->comment('1 = bautizado (la fecha de bautismo es opcional)');
        });

        // Quien ya tiene fecha de bautismo está bautizado
        DB::table('personas')->whereNotNull('fecha_bautismo')->update(['bautizado' => 1]);
    }

    public function down(): void
    {
        Schema::table('personas', function (Blueprint $table) {
            $table->dropColumn('bautizado');
        });
    }
};
