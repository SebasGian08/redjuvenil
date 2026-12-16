<?php

namespace Database\Seeders;

use App\Models\Permiso;
use App\Models\Rol;
use Illuminate\Database\Seeder;

/**
 * Crea los permisos base del sistema (uno por acción y módulo)
 * y los asigna a los roles iniciales.
 *
 * Ejecutar:  php artisan db:seed --class=PermisosSeeder
 * Se puede ejecutar varias veces sin duplicar nada.
 */
class PermisosSeeder extends Seeder
{
    /** módulo => nombre visible */
    public const MODULOS = [
        'usuarios'    => 'Usuarios',
        'roles'       => 'Roles',
        'permisos'    => 'Permisos',
        'personas'    => 'Personas',
        'ministerios' => 'Ministerios',
        'celulas'     => 'Células',
        'tipos_persona' => 'Tipos de persona',
        'tipos_contacto' => 'Tipos de contacto',
        'seguimientos' => 'Seguimiento',
    ];

    /** acción => nombre visible */
    public const ACCIONES = [
        'ver'      => 'Ver',
        'crear'    => 'Crear',
        'editar'   => 'Editar',
        'eliminar' => 'Eliminar',
    ];

    public function run(): void
    {
        foreach (self::MODULOS as $modulo => $nombreModulo) {
            foreach (self::ACCIONES as $accion => $nombreAccion) {
                Permiso::firstOrCreate(
                    ['codigo' => "{$modulo}.{$accion}"],
                    [
                        'nombre' => "{$nombreAccion} {$nombreModulo}",
                        'modulo' => $nombreModulo,
                        'descripcion' => "Permite {$nombreAccion} en el módulo {$nombreModulo}",
                        'estado' => 1,
                    ]
                );
            }
        }

        // Permiso especial: ver y registrar el seguimiento de todas las células
        Permiso::firstOrCreate(
            ['codigo' => 'seguimientos.todas'],
            [
                'nombre' => 'Seguimiento de todas las células',
                'modulo' => 'Seguimiento',
                'descripcion' => 'Ve y registra el seguimiento de todas las células, no solo donde es tutor o timoneo',
                'estado' => 1,
            ]
        );

        $todos = Permiso::pluck('id');
        $ver = Permiso::where('codigo', 'like', '%.ver')->pluck('id');
        $congregacion = Permiso::where(function ($q) {
            foreach (['personas', 'ministerios', 'celulas'] as $m) {
                $q->orWhere('codigo', 'like', "{$m}.%");
            }
        })->orWhereIn('codigo', ['seguimientos.ver', 'seguimientos.crear', 'seguimientos.editar', 'seguimientos.eliminar', 'tipos_contacto.ver'])->pluck('id');

        // ADMINISTRADOR: todo
        Rol::where('nombre', 'ADMINISTRADOR')->first()?->permisos()->syncWithoutDetaching($todos);

        // LIDER y TIMONEO: gestión de personas, ministerios y células, y seguimiento de sus células
        foreach (['LIDER', 'TIMONEO'] as $rol) {
            Rol::where('nombre', $rol)->first()?->permisos()->syncWithoutDetaching($congregacion);
        }

        // SERVIDOR y CONSULTA: solo ver
        foreach (['SERVIDOR', 'CONSULTA'] as $rol) {
            Rol::where('nombre', $rol)->first()?->permisos()->syncWithoutDetaching($ver);
        }

        $this->command->info('Permisos creados: ' . $todos->count());
    }
}
