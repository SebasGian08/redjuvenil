<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Datos iniciales de las tablas maestras: roles, tipos de persona,
 * ministerios y tipos de contacto.
 *
 * Ejecutar:  php artisan db:seed --class=CatalogosSeeder
 * Se puede ejecutar varias veces: solo agrega lo que falta y no cambia lo ya editado.
 */
class CatalogosSeeder extends Seeder
{
    public const ROLES = [
        ['ADMINISTRADOR', 'Acceso completo al sistema'],
        ['LIDER', 'Gestión de ministerio y células'],
        ['TIMONEO', 'Apoyo en la gestión de células'],
        ['SERVIDOR', 'Acceso operativo'],
        ['CONSULTA', 'Acceso de solo lectura'],
    ];

    public const TIPOS_PERSONA = [
        ['MIEMBRO', 'Miembro de la congregación'],
        ['VISITANTE', 'Persona visitante'],
        ['BAUTIZADO', 'Persona bautizada (se asigna automáticamente)'],
        ['TUTOR', 'Persona con función de liderazgo'],
        ['SERVIDOR', 'Persona que sirve en la iglesia'],
        ['SUPERVISOR', 'Encargado de supervisar a los tutores'],
        ['TIMOTEO', 'Apoyo del tutor'],
        ['COORDINADOR', 'Encargado de velar el ministerio'],
        ['PASTOR', 'Pastor de la red juvenil'],
    ];

    /** [código, nombre, descripción] */
    public const MINISTERIOS = [
        ['NISSI', 'NISSI', 'Ministerio de adolescentes'],
        ['JAC', 'JAC', 'Ministerio de jóvenes'],
        ['JOAS', 'JOAS', 'Ministerio de adultos'],
    ];

    public const TIPOS_CONTACTO = [
        ['LLAMADA', 'Llamada telefónica'],
        ['WHATSAPP', 'Mensaje o llamada por WhatsApp'],
        ['VISITA', 'Visita a su casa'],
        ['ENCUENTRO', 'Reunión o conversación en persona'],
        ['REUNIÓN DE CÉLULA', 'Conversación durante la reunión de célula'],
    ];

    public function run(): void
    {
        foreach (self::ROLES as [$nombre, $descripcion]) {
            $this->agregar('roles', ['nombre' => $nombre], ['descripcion' => $descripcion, 'estado' => 1]);
        }

        foreach (self::TIPOS_PERSONA as [$nombre, $descripcion]) {
            $this->agregar('personas_tipo', ['nombre' => $nombre], ['descripcion' => $descripcion, 'estado' => 1]);
        }

        foreach (self::MINISTERIOS as [$codigo, $nombre, $descripcion]) {
            $this->agregar('ministerios', ['codigo' => $codigo], ['nombre' => $nombre, 'descripcion' => $descripcion, 'estado' => 1]);
        }

        foreach (self::TIPOS_CONTACTO as [$nombre, $descripcion]) {
            $this->agregar('tipos_contacto', ['nombre' => $nombre], ['descripcion' => $descripcion, 'estado' => 1]);
        }

        $this->command->info('Catálogos listos: roles, tipos de persona, ministerios y tipos de contacto.');
    }

    /** Inserta la fila solo si no existe (no pisa cambios hechos desde el sistema). */
    private function agregar(string $tabla, array $clave, array $datos): void
    {
        if (! DB::table($tabla)->where($clave)->exists()) {
            DB::table($tabla)->insert($clave + $datos);
        }
    }
}
