<?php

namespace App\Services;

use App\Models\Ministerio;
use App\Models\Persona;
use App\Models\TipoPersona;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

/**
 * Valida e importa personas desde las filas de la plantilla Excel.
 * El navegador lee el Excel y envía las filas como JSON (cabecera normalizada => valor).
 */
class ImportadorPersonas
{
    public const MAX_FILAS = 1000;

    /**
     * Columnas de la plantilla: clave interna => [título en Excel, obligatorio, ayuda]
     */
    public const COLUMNAS = [
        'nombres'          => ['Nombres', true, 'Texto, máx. 100'],
        'apellido_paterno' => ['Apellido paterno', false, 'Texto, máx. 80'],
        'apellido_materno' => ['Apellido materno', false, 'Texto, máx. 80'],
        'tipo_persona'     => ['Tipo de persona', true, 'Uno de los tipos activos'],
        'ministerio'       => ['Ministerio', false, 'Código o nombre; varios separados por coma'],
        'sexo'             => ['Sexo', false, 'M, F u OTRO (también Masculino / Femenino)'],
        'fecha_nacimiento' => ['Fecha de nacimiento', false, 'dd/mm/aaaa'],
        'celular'          => ['Celular', false, 'Máx. 30'],
        'telefono'         => ['Teléfono', false, 'Máx. 30'],
        'email'            => ['Correo', false, 'Correo válido'],
        'direccion'        => ['Dirección', false, 'Máx. 250'],
        'fecha_conversion' => ['Fecha de conversión', false, 'dd/mm/aaaa'],
        'bautizado'        => ['Bautizado', false, 'SI o NO (vacío = NO; si pones fecha de bautismo, cuenta como SI)'],
        'fecha_bautismo'   => ['Fecha de bautismo', false, 'dd/mm/aaaa (opcional aunque sea SI)'],
        'observaciones'    => ['Observaciones', false, 'Texto libre'],
    ];

    /** @var array<string,int> nombre del tipo en mayúsculas => id */
    private array $tipos;

    /** @var array<string,int> código o nombre del ministerio en mayúsculas => id */
    private array $ministerios;

    /** @var array<string,bool> nombres completos que ya existen en la base */
    private array $existentes;

    public function __construct()
    {
        $this->tipos = TipoPersona::where('estado', 1)->pluck('id', 'nombre')
            ->mapWithKeys(fn ($id, $nombre) => [mb_strtoupper($nombre) => $id])
            ->all();

        $this->ministerios = [];
        foreach (Ministerio::where('estado', 1)->get(['id', 'codigo', 'nombre']) as $m) {
            $this->ministerios[mb_strtoupper(trim($m->nombre))] = $m->id;
            if ($m->codigo) {
                $this->ministerios[mb_strtoupper(trim($m->codigo))] = $m->id;
            }
        }

        $this->existentes = Persona::query()
            ->get(['nombres', 'apellido_paterno', 'apellido_materno'])
            ->mapWithKeys(fn ($p) => [$this->claveNombre($p->nombres, $p->apellido_paterno, $p->apellido_materno) => true])
            ->all();
    }

    public function tiposActivos(): array
    {
        return array_keys($this->tipos);
    }

    /**
     * Revisa todas las filas.
     * Devuelve por fila: numero (fila del Excel), datos listos para guardar, errores y advertencias.
     */
    public function revisar(array $filas): array
    {
        $resultado = [];
        $vistos = [];

        foreach (array_values($filas) as $i => $fila) {
            $numero = $i + 2; // fila 1 = cabecera
            [$datos, $errores, $advertencias] = $this->revisarFila(is_array($fila) ? $fila : []);

            if (empty($errores)) {
                $clave = $this->claveNombre($datos['nombres'], $datos['apellido_paterno'], $datos['apellido_materno']);

                if (isset($this->existentes[$clave])) {
                    $advertencias[] = 'Ya existe una persona con este nombre.';
                }
                if (isset($vistos[$clave])) {
                    $advertencias[] = "Nombre repetido en el archivo (fila {$vistos[$clave]}).";
                } else {
                    $vistos[$clave] = $numero;
                }
            }

            $resultado[] = [
                'fila' => $numero,
                'datos' => $datos,
                'errores' => $errores,
                'advertencias' => $advertencias,
            ];
        }

        return $resultado;
    }

    /** Guarda solo las filas sin errores. Devuelve cuántas se guardaron. */
    public function importar(array $filas): int
    {
        $validas = array_filter($this->revisar($filas), fn ($f) => empty($f['errores']));
        $ministerios = app(GestionMinisterios::class);

        DB::transaction(function () use ($validas, $ministerios) {
            foreach ($validas as $fila) {
                $datos = $fila['datos'];
                $ministerioIds = $datos['ministerios'] ?? [];
                unset($datos['ministerios']);

                $persona = Persona::create($datos);
                $ministerios->sincronizar($persona, $ministerioIds);
            }
        });

        return count($validas);
    }

    private function revisarFila(array $fila): array
    {
        $errores = [];
        $advertencias = [];

        $texto = function (string $clave) use ($fila): ?string {
            $valor = $fila[$clave] ?? null;
            if ($valor === null) {
                return null;
            }
            $valor = preg_replace('/\s+/u', ' ', trim((string) $valor));
            return $valor === '' ? null : $valor;
        };

        // Tipo de persona por nombre
        $tipoTexto = $texto('tipo_persona');
        $tipoId = null;
        if ($tipoTexto !== null) {
            $tipoId = $this->tipos[mb_strtoupper($tipoTexto)] ?? null;
            if (! $tipoId) {
                $errores[] = "Tipo de persona \"{$tipoTexto}\" no existe o está inactivo.";
            }
        }

        // Ministerios: código o nombre, varios separados por coma
        $ministerioIds = [];
        $ministerioTexto = $texto('ministerio');
        if ($ministerioTexto !== null) {
            foreach (preg_split('/[,;\/]+/', $ministerioTexto) as $parte) {
                $parte = trim($parte);
                if ($parte === '') {
                    continue;
                }
                $id = $this->ministerios[mb_strtoupper($parte)] ?? null;
                if ($id) {
                    $ministerioIds[] = $id;
                } else {
                    $errores[] = "Ministerio \"{$parte}\" no existe o está inactivo.";
                }
            }
        }

        // Sexo
        $sexoTexto = $texto('sexo');
        $sexo = null;
        if ($sexoTexto !== null) {
            $sexo = match (mb_strtoupper(Str::ascii($sexoTexto))) {
                'M', 'MASCULINO', 'HOMBRE', 'H' => 'M',
                'F', 'FEMENINO', 'MUJER' => 'F',
                'OTRO', 'O' => 'OTRO',
                default => null,
            };
            if (! $sexo) {
                $errores[] = "Sexo \"{$sexoTexto}\" no válido (usa M, F u OTRO).";
            }
        }

        // Fechas
        $fechas = [];
        foreach (['fecha_nacimiento' => 'Fecha de nacimiento', 'fecha_conversion' => 'Fecha de conversión', 'fecha_bautismo' => 'Fecha de bautismo'] as $campo => $titulo) {
            $valor = $texto($campo);
            $fechas[$campo] = null;
            if ($valor === null) {
                continue;
            }
            $fecha = $this->leerFecha($valor);
            if (! $fecha) {
                $errores[] = "{$titulo} \"{$valor}\" no es una fecha válida (usa dd/mm/aaaa).";
            } elseif ($fecha->isFuture()) {
                $errores[] = "{$titulo} no puede ser una fecha futura.";
            } else {
                $fechas[$campo] = $fecha->toDateString();
            }
        }

        // Bautizado: SI / NO; con fecha de bautismo siempre es SI
        $bautizadoTexto = $texto('bautizado');
        $bautizado = 0;
        if ($bautizadoTexto !== null) {
            $bautizado = match (mb_strtoupper(Str::ascii($bautizadoTexto))) {
                'SI', 'S', 'X', '1', 'YES' => 1,
                'NO', 'N', '0' => 0,
                default => null,
            };
            if ($bautizado === null) {
                $errores[] = "Bautizado \"{$bautizadoTexto}\" no válido (usa SI o NO).";
                $bautizado = 0;
            }
        }
        if ($fechas['fecha_bautismo']) {
            $bautizado = 1;
        }
        // Tipo BAUTIZADO sin indicar la columna Bautizado: está bautizado
        if ($bautizadoTexto === null && $tipoTexto !== null && mb_strtoupper($tipoTexto) === TipoPersona::BAUTIZADO) {
            $bautizado = 1;
        }

        $datos = [
            'tipo_persona_id' => $tipoId,
            'nombres' => $texto('nombres'),
            'apellido_paterno' => $texto('apellido_paterno'),
            'apellido_materno' => $texto('apellido_materno'),
            'sexo' => $sexo,
            'fecha_nacimiento' => $fechas['fecha_nacimiento'],
            'celular' => $texto('celular'),
            'telefono' => $texto('telefono'),
            'email' => $texto('email') ? mb_strtolower($texto('email')) : null,
            'direccion' => $texto('direccion'),
            'fecha_conversion' => $fechas['fecha_conversion'],
            'bautizado' => $bautizado,
            'fecha_bautismo' => $fechas['fecha_bautismo'],
            'observaciones' => $texto('observaciones'),
            'estado' => 1,
            'ministerios' => array_values(array_unique($ministerioIds)),
        ];

        $validador = Validator::make($datos, [
            'nombres' => ['required', 'max:100'],
            'apellido_paterno' => ['nullable', 'max:80'],
            'apellido_materno' => ['nullable', 'max:80'],
            'celular' => ['nullable', 'max:30'],
            'telefono' => ['nullable', 'max:30'],
            'email' => ['nullable', 'email', 'max:150'],
            'direccion' => ['nullable', 'max:250'],
            'observaciones' => ['nullable', 'max:2000'],
        ], [
            'nombres.required' => 'Falta el nombre (obligatorio).',
        ], [
            'apellido_paterno' => 'apellido paterno',
            'apellido_materno' => 'apellido materno',
            'telefono' => 'teléfono',
            'email' => 'correo',
            'direccion' => 'dirección',
        ]);

        $errores = array_merge($validador->errors()->all(), $errores);

        if ($tipoTexto === null) {
            $errores[] = 'Falta el tipo de persona (obligatorio).';
        }

        return [$datos, $errores, $advertencias];
    }

    private function leerFecha(string $valor): ?Carbon
    {
        foreach (['d/m/Y', 'd-m-Y', 'Y-m-d', 'd/m/y', 'd.m.Y'] as $formato) {
            try {
                $fecha = Carbon::createFromFormat('!' . $formato, $valor);
                if ($fecha && $fecha->format($formato) === $valor) {
                    return $fecha;
                }
            } catch (\Throwable) {
                // probar el siguiente formato
            }
        }

        // Variante con día o mes de un dígito: 5/3/2001
        if (preg_match('#^(\d{1,2})[/\-.](\d{1,2})[/\-.](\d{4})$#', $valor, $m) && checkdate((int) $m[2], (int) $m[1], (int) $m[3])) {
            return Carbon::create((int) $m[3], (int) $m[2], (int) $m[1])->startOfDay();
        }

        return null;
    }

    private function claveNombre(?string $nombres, ?string $paterno, ?string $materno): string
    {
        return mb_strtoupper(Str::ascii(preg_replace('/\s+/u', ' ', trim("{$nombres} {$paterno} {$materno}"))));
    }
}
