<?php

namespace Database\Seeders;

use App\Models\Rol;
use App\Models\Usuario;
use Illuminate\Database\Seeder;

/**
 * Crea el usuario administrador inicial con los datos de ADMIN_* del archivo .env
 * y le asigna el rol ADMINISTRADOR.
 *
 * Ejecutar:  php artisan db:seed --class=AdminUsuarioSeeder
 */
class AdminUsuarioSeeder extends Seeder
{
    public function run(): void
    {
        $username = env('ADMIN_USERNAME', 'admin');
        $password = env('ADMIN_PASSWORD');

        if (empty($password)) {
            $this->command->error('Define ADMIN_PASSWORD en el archivo .env antes de ejecutar este seeder.');
            return;
        }

        $usuario = Usuario::firstOrNew(['username' => $username]);
        $usuario->email = env('ADMIN_EMAIL') ?: null;
        $usuario->password = $password; // se encripta automáticamente (cast "hashed")
        $usuario->estado = 1;
        $usuario->save();

        $rol = Rol::firstOrCreate(
            ['nombre' => 'ADMINISTRADOR'],
            ['descripcion' => 'Acceso completo al sistema', 'estado' => 1]
        );

        $usuario->roles()->syncWithoutDetaching([$rol->id]);

        $this->command->info("Usuario administrador '{$username}' listo.");
    }
}
