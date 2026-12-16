<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Datos iniciales para una base nueva:  php artisan migrate --seed
     * (o, si las tablas ya existen:  php artisan db:seed)
     *
     * El orden importa: primero los roles, luego sus permisos y al final el administrador.
     */
    public function run(): void
    {
        $this->call([
            CatalogosSeeder::class,
            PermisosSeeder::class,
            AdminUsuarioSeeder::class,
        ]);
    }
}
