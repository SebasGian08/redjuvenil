<?php

namespace App\Services;

use App\Models\Persona;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Arma los datos del reporte de personas para Excel según los filtros y columnas elegidos.
 * El navegador recibe las filas como JSON y genera el .xlsx.
 */
class ExportadorPersonas
{
    /** Columnas disponibles: clave => [título, tipo (texto|numero|fecha), marcada por defecto] */
    public const COLUMNAS = [
        'nombre_completo'  => ['Nombre completo', 'texto', true],
        'nombres'          => ['Nombres', 'texto', false],
        'apellido_paterno' => ['Apellido paterno', 'texto', false],
        'apellido_materno' => ['Apellido materno', 'texto', false],
        'tipo'             => ['Tipo de persona', 'texto', true],
        'ministerio'       => ['Ministerio', 'texto', true],
        'celula'           => ['Célula', 'texto', true],
        'cargo_celula'     => ['Rol en la célula', 'texto', true],
        'sexo'             => ['Sexo', 'texto', true],
        'fecha_nacimiento' => ['Fecha de nacimiento', 'fecha', false],
        'edad'             => ['Edad', 'numero', true],
        'celular'          => ['Celular', 'texto', true],
        'telefono'         => ['Teléfono', 'texto', false],
        'email'            => ['Correo', 'texto', false],
        'direccion'        => ['Dirección', 'texto', false],
        'distrito'         => ['Distrito', 'texto', false],
        'grado_instruccion' => ['Grado de instrucción', 'texto', false],
        'profesion'        => ['Profesión', 'texto', false],
        'emergencia_nombre' => ['Contacto de emergencia', 'texto', false],
        'emergencia_celular' => ['Celular de emergencia', 'texto', false],
        'fecha_conversion' => ['Fecha de conversión', 'fecha', false],
        'bautizado'        => ['Bautizado', 'texto', true],
        'fecha_bautismo'   => ['Fecha de bautismo', 'fecha', false],
        'estado'           => ['Estado', 'texto', false],
        'usuario'          => ['Usuario del sistema', 'texto', false],
        'observaciones'    => ['Observaciones', 'texto', false],
    ];

    public const ORDENES = [
        'nombre'     => 'Nombre',
        'apellido'   => 'Apellido paterno',
        'edad'       => 'Edad (menor a mayor)',
        'celula'     => 'Célula',
        'ministerio' => 'Ministerio',
        'tipo'       => 'Tipo de persona',
    ];

    public const SEPARAR = [
        ''           => 'Todo en una sola hoja',
        'celula'     => 'Una hoja por célula',
        'ministerio' => 'Una hoja por ministerio',
        'tipo'       => 'Una hoja por tipo de persona',
    ];

    private const SEXOS = ['M' => 'Masculino', 'F' => 'Femenino', 'OTRO' => 'Otro'];

    /**
     * @param  array  $f  filtros validados
     * @param  string[]  $columnas  claves de COLUMNAS, en el orden pedido
     * @return array{columnas: array, filas: array}
     */
    public function generar(array $f, array $columnas): array
    {
        $personas = $this->consulta($f)
            ->with(['tipo', 'usuario', 'ministeriosActivos', 'celulasActuales.celula', 'cargosCelula.celula'])
            ->get();

        $filas = $personas->map(function (Persona $p) use ($columnas, $f) {
            $enCelulas = $this->celulasDe($p);
            $valores = [];
            foreach ($columnas as $c) {
                $valores[] = $this->valor($p, $c, $enCelulas);
            }

            return [
                'v' => $valores,
                'hoja' => match ($f['separar'] ?? '') {
                    'celula' => $enCelulas->pluck('celula')->first() ?: 'Sin célula',
                    'ministerio' => $p->ministeriosActivos->pluck('nombre')->first() ?: 'Sin ministerio',
                    'tipo' => $p->tipo?->nombre ?: 'Sin tipo',
                    default => 'Personas',
                },
                'orden' => $this->claveOrden($p, $f['orden'] ?? 'nombre', $enCelulas),
            ];
        })
            ->sortBy('orden', SORT_NATURAL | SORT_FLAG_CASE)
            ->values()
            ->map(fn ($fila) => ['v' => $fila['v'], 'hoja' => $fila['hoja']]);

        return [
            'columnas' => array_map(fn ($c) => [
                'titulo' => self::COLUMNAS[$c][0],
                'tipo' => self::COLUMNAS[$c][1],
            ], $columnas),
            'filas' => $filas->all(),
        ];
    }

    private function consulta(array $f): Builder
    {
        $q = trim((string) ($f['q'] ?? ''));
        $celula = (string) ($f['celula'] ?? '');
        $ministerio = (string) ($f['ministerio'] ?? '');
        $hoy = Carbon::today();

        return Persona::query()
            ->when($q !== '', fn ($query) => $query->where(function ($w) use ($q) {
                $w->where(DB::raw("CONCAT_WS(' ', nombres, apellido_paterno, apellido_materno)"), 'like', "%{$q}%")
                  ->orWhere('celular', 'like', "%{$q}%")
                  ->orWhere('telefono', 'like', "%{$q}%")
                  ->orWhere('email', 'like', "%{$q}%");
            }))
            ->when(! empty($f['tipo']), fn ($query) => $query->whereIn('tipo_persona_id', (array) $f['tipo']))
            ->when($ministerio === 'sin', fn ($query) => $query->doesntHave('ministeriosActivos'))
            ->when($ministerio !== '' && $ministerio !== 'sin', fn ($query) => $query->whereHas('ministeriosActivos', fn ($m) => $m->where('ministerios.id', (int) $ministerio)))
            ->when($celula === 'sin', fn ($query) => $query->doesntHave('celulasActuales')->doesntHave('cargosCelula'))
            ->when($celula === 'con', fn ($query) => $query->where(fn ($w) => $w->has('celulasActuales')->orHas('cargosCelula')))
            ->when(ctype_digit($celula), fn ($query) => $query->where(fn ($w) => $w
                ->whereHas('celulasActuales', fn ($c) => $c->where('celula_id', (int) $celula))
                ->orWhereHas('cargosCelula', fn ($c) => $c->where('celula_id', (int) $celula))))
            // Rol en la célula (si además se eligió una célula, el rol debe ser en esa célula)
            ->when(! empty($f['rol']), function ($query) use ($f, $celula) {
                $rol = $f['rol'];
                $enCelula = fn ($c) => ctype_digit($celula) ? $c->where('celula_id', (int) $celula) : $c;
                return $rol === 'INTEGRANTE'
                    ? $query->whereHas('celulasActuales', $enCelula)
                    : $query->whereHas('cargosCelula', fn ($c) => $enCelula($c->where('cargo', $rol)));
            })
            ->when(($f['sexo'] ?? '') !== '', fn ($query) => $query->where('sexo', $f['sexo']))
            ->when(($f['estado'] ?? '') !== '', fn ($query) => $query->where('estado', (int) $f['estado']))
            ->when(($f['bautizado'] ?? '') !== '', fn ($query) => $query->where('bautizado', (int) $f['bautizado']))
            // Edad: quien tiene "desde" años nació en o antes de hoy - desde años
            ->when(isset($f['edad_desde']) && $f['edad_desde'] !== '', fn ($query) => $query->whereDate('fecha_nacimiento', '<=', $hoy->copy()->subYears((int) $f['edad_desde'])))
            ->when(isset($f['edad_hasta']) && $f['edad_hasta'] !== '', fn ($query) => $query->whereDate('fecha_nacimiento', '>', $hoy->copy()->subYears((int) $f['edad_hasta'] + 1)))
            ->when(! empty($f['mes_cumple']), fn ($query) => $query->whereMonth('fecha_nacimiento', (int) $f['mes_cumple']));
    }

    /** Células actuales de la persona: [celula => nombre, codigo, rol]. Un cargo prima sobre ser integrante. */
    private function celulasDe(Persona $p)
    {
        $cargos = $p->cargosCelula->toBase()->map(fn ($r) => [
            'celula' => $r->celula?->nombre, 'codigo' => $r->celula?->codigo, 'rol' => $r->puesto, 'id' => $r->celula_id,
        ]);
        $integrante = $p->celulasActuales->toBase()
            ->reject(fn ($i) => $p->cargosCelula->contains('celula_id', $i->celula_id))
            ->map(fn ($i) => ['celula' => $i->celula?->nombre, 'codigo' => $i->celula?->codigo, 'rol' => 'Integrante', 'id' => $i->celula_id]);

        return $cargos->merge($integrante)->values();
    }

    private function valor(Persona $p, string $columna, $enCelulas)
    {
        $fecha = fn ($d) => $d?->format('Y-m-d');

        return match ($columna) {
            'nombre_completo' => $p->nombre_completo,
            'nombres' => $p->nombres,
            'apellido_paterno' => $p->apellido_paterno,
            'apellido_materno' => $p->apellido_materno,
            'tipo' => $p->tipo?->nombre,
            'ministerio' => $p->ministeriosActivos->pluck('nombre')->implode(', '),
            'celula' => $enCelulas->pluck('celula')->implode(', ') ?: 'Sin célula',
            'cargo_celula' => $enCelulas->pluck('rol')->implode(', '),
            'sexo' => self::SEXOS[$p->sexo] ?? $p->sexo,
            'fecha_nacimiento' => $fecha($p->fecha_nacimiento),
            'edad' => $p->edad,
            'celular' => $p->celular,
            'telefono' => $p->telefono,
            'email' => $p->email,
            'direccion' => $p->direccion,
            'distrito' => $p->distrito,
            'grado_instruccion' => Persona::GRADOS[$p->grado_instruccion] ?? $p->grado_instruccion,
            'profesion' => $p->profesion,
            'emergencia_nombre' => $p->emergencia_nombre,
            'emergencia_celular' => $p->emergencia_celular,
            'fecha_conversion' => $fecha($p->fecha_conversion),
            'bautizado' => $p->bautizado ? 'Sí' : 'No',
            'fecha_bautismo' => $fecha($p->fecha_bautismo),
            'estado' => $p->estado ? 'Activo' : 'Inactivo',
            'usuario' => $p->usuario?->username,
            'observaciones' => $p->observaciones,
            default => null,
        };
    }

    private function claveOrden(Persona $p, string $orden, $enCelulas): string
    {
        $nombre = mb_strtolower($p->nombre_completo);

        return match ($orden) {
            'apellido' => mb_strtolower(trim("{$p->apellido_paterno} {$p->apellido_materno} {$p->nombres}")),
            // Sin fecha de nacimiento al final
            'edad' => ($p->edad === null ? '999' : str_pad((string) $p->edad, 3, '0', STR_PAD_LEFT)) . " {$nombre}",
            'celula' => ($enCelulas->pluck('celula')->first() ? mb_strtolower($enCelulas->pluck('celula')->first()) : "\u{FFFF}") . " {$nombre}",
            'ministerio' => mb_strtolower($p->ministeriosActivos->pluck('nombre')->first() ?? "\u{FFFF}") . " {$nombre}",
            'tipo' => mb_strtolower($p->tipo?->nombre ?? "\u{FFFF}") . " {$nombre}",
            default => $nombre,
        };
    }
}
