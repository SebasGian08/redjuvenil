<?php

namespace App\Http\Controllers;

use App\Models\Ministerio;
use App\Models\Persona;
use App\Models\TipoPersona;
use App\Services\ExportadorPersonas;
use App\Services\GestionMinisterios;
use App\Services\ImportadorPersonas;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class PersonaController extends Controller
{
    public function __construct(private GestionMinisterios $ministeriosServicio)
    {
        $this->middleware('can:personas.ver')->only('index', 'exportar');
        $this->middleware('can:personas.crear')->only('create', 'store', 'importarRevisar', 'importar');
        $this->middleware('can:personas.editar')->only('edit', 'update', 'rapido');
        $this->middleware('can:personas.eliminar')->only('destroy');
    }

    public function index(Request $request)
    {
        $q = trim((string) $request->query('q'));
        $tipoId = $request->query('tipo');
        $sexo = (string) $request->query('sexo');
        $estado = $request->query('estado');
        $ministerioId = (string) $request->query('ministerio');

        $personas = Persona::query()
            ->with(['tipo', 'usuario', 'ministeriosActivos', 'celulasActuales.celula', 'cargosCelula.celula'])
            ->when($q !== '', fn ($query) => $query->where(function ($w) use ($q) {
                $w->where(DB::raw("CONCAT_WS(' ', nombres, apellido_paterno, apellido_materno)"), 'like', "%{$q}%")
                  ->orWhere('celular', 'like', "%{$q}%")
                  ->orWhere('telefono', 'like', "%{$q}%")
                  ->orWhere('email', 'like', "%{$q}%");
            }))
            ->when($tipoId, fn ($query) => $query->where('tipo_persona_id', $tipoId))
            ->when($ministerioId === 'sin', fn ($query) => $query->doesntHave('ministeriosActivos'))
            ->when($ministerioId !== '' && $ministerioId !== 'sin', fn ($query) => $query->whereHas('ministeriosActivos', fn ($m) => $m->where('ministerios.id', (int) $ministerioId)))
            ->when($sexo !== '', fn ($query) => $query->where('sexo', $sexo))
            ->when($estado !== null && $estado !== '', fn ($query) => $query->where('estado', (int) $estado))
            ->orderBy('nombres')
            ->orderBy('apellido_paterno')
            ->paginate(15)
            ->withQueryString();

        return view('personas.index', [
            'personas' => $personas,
            'q' => $q,
            'tipoId' => $tipoId,
            'sexo' => $sexo,
            'estado' => $estado,
            'ministerioId' => $ministerioId,
            'ministerios' => Ministerio::orderBy('nombre')->get(),
            'tipos' => TipoPersona::orderBy('nombre')->get(),
            'celulasExport' => \App\Models\Celula::orderBy('codigo')->get(['id', 'codigo', 'nombre']),
            'columnasImport' => ImportadorPersonas::COLUMNAS,
            'maxFilasImport' => ImportadorPersonas::MAX_FILAS,
        ]);
    }

    /** Datos del reporte Excel (el navegador arma el archivo). */
    public function exportar(Request $request, ExportadorPersonas $exportador)
    {
        $f = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'tipo' => ['nullable', 'array'],
            'tipo.*' => ['integer'],
            'ministerio' => ['nullable', 'string', 'max:10'],
            'celula' => ['nullable', 'string', 'max:10'],
            'rol' => ['nullable', Rule::in(['SUPERVISOR', 'LIDER', 'TIMONEO', 'INTEGRANTE'])],
            'sexo' => ['nullable', Rule::in(['M', 'F', 'OTRO'])],
            'estado' => ['nullable', Rule::in(['0', '1'])],
            'bautizado' => ['nullable', Rule::in(['0', '1'])],
            'edad_desde' => ['nullable', 'integer', 'min:0', 'max:120'],
            'edad_hasta' => ['nullable', 'integer', 'min:0', 'max:120'],
            'mes_cumple' => ['nullable', 'integer', 'min:1', 'max:12'],
            'orden' => ['nullable', Rule::in(array_keys(ExportadorPersonas::ORDENES))],
            'separar' => ['nullable', Rule::in(array_keys(ExportadorPersonas::SEPARAR))],
            'columnas' => ['required', 'array', 'min:1'],
            'columnas.*' => [Rule::in(array_keys(ExportadorPersonas::COLUMNAS))],
        ], [
            'columnas.required' => 'Elige al menos una columna.',
        ]);

        return response()->json($exportador->generar($f, array_values(array_unique($f['columnas']))));
    }

    public function create()
    {
        return view('personas.form', [
            'persona' => new Persona(['estado' => 1]),
            'tipos' => $this->tiposActivos(),
            'ministerios' => $this->ministeriosActivos(),
            'ministeriosPersona' => collect(),
        ]);
    }

    public function store(Request $request)
    {
        $datos = $this->validar($request);
        $ministerioIds = $datos['ministerios'];
        unset($datos['ministerios']);

        $persona = DB::transaction(function () use ($datos, $ministerioIds) {
            $persona = Persona::create($datos);
            $this->ministeriosServicio->sincronizar($persona, $ministerioIds);

            return $persona;
        });

        return redirect()->route('personas.index')->with('ok', "Persona {$persona->nombre_completo} registrada.");
    }

    public function edit(Persona $persona)
    {
        return view('personas.form', [
            'persona' => $persona,
            'tipos' => $this->tiposActivos($persona->tipo_persona_id),
            'ministerios' => $this->ministeriosActivos($persona->ministeriosActivos()->pluck('ministerios.id')->all()),
            'ministeriosPersona' => $persona->ministeriosActivos()->get()->keyBy('id'),
        ]);
    }

    public function update(Request $request, Persona $persona)
    {
        $datos = $this->validar($request);
        $ministerioIds = $datos['ministerios'];
        unset($datos['ministerios']);

        DB::transaction(function () use ($persona, $datos, $ministerioIds) {
            $persona->update($datos);
            $this->ministeriosServicio->sincronizar($persona, $ministerioIds);
        });

        return redirect()->route('personas.index')->with('ok', "Persona {$persona->nombre_completo} actualizada.");
    }

    /** Edición rápida desde el listado: cambia un solo campo y devuelve las celdas actualizadas. */
    public function rapido(Request $request, Persona $persona)
    {
        $reglas = [
            'tipo_persona_id' => ['required', 'integer', Rule::exists('personas_tipo', 'id')->where('estado', 1)],
            'fecha_nacimiento' => ['nullable', 'date_format:Y-m-d', 'before_or_equal:today'],
            'celular' => ['nullable', 'string', 'max:30'],
            'bautizado' => ['required', Rule::in([0, 1])],
            'estado' => ['required', Rule::in([0, 1])],
        ];
        $etiquetas = [
            'tipo_persona_id' => 'tipo de persona',
            'fecha_nacimiento' => 'fecha de nacimiento',
        ];

        $campo = $request->validate(['campo' => ['required', Rule::in(array_keys($reglas))]])['campo'];
        $valor = $request->validate(['valor' => $reglas[$campo]], [
            'before_or_equal' => 'La :attribute no puede ser una fecha futura.',
        ], ['valor' => $etiquetas[$campo] ?? $campo])['valor'] ?? null;

        $cambios = [$campo => $valor];
        // Mismas reglas del formulario: sin bautizo no hay fecha, y elegir BAUTIZADO marca el bautizo
        if ($campo === 'bautizado' && ! (int) $valor) {
            $cambios['fecha_bautismo'] = null;
        }
        if ($campo === 'tipo_persona_id' && TipoPersona::whereKey($valor)->value('nombre') === TipoPersona::BAUTIZADO) {
            $cambios['bautizado'] = 1;
        }

        $persona->update($cambios);
        $persona->load('tipo');

        $mensaje = $campo === 'tipo_persona_id' && (int) $persona->tipo_persona_id !== (int) $valor
            ? "{$persona->nombre_completo} está bautizado(a), por eso su tipo sigue siendo {$persona->tipo?->nombre}."
            : "{$persona->nombre_completo}: cambio guardado.";

        $valores = [
            'tipo_persona_id' => $persona->tipo_persona_id,
            'fecha_nacimiento' => $persona->fecha_nacimiento?->format('Y-m-d'),
            'celular' => $persona->celular,
            'bautizado' => (int) $persona->bautizado,
            'estado' => (int) $persona->estado,
        ];

        return response()->json([
            'mensaje' => $mensaje,
            'fecha_bautismo' => $persona->fecha_bautismo?->format('d/m/Y') ?? '',
            'celdas' => collect($valores)->map(fn ($v, $c) => [
                'valor' => (string) $v,
                'html' => trim(view('personas.partials.celda', ['p' => $persona, 'campo' => $c])->render()),
            ]),
        ]);
    }

    public function destroy(Persona $persona)
    {
        if ($persona->usuario) {
            return back()->with('error', "{$persona->nombre_completo} tiene el usuario {$persona->usuario->username}. Desvincúlalo en Seguridad → Usuarios antes de eliminarla.");
        }

        // Borrado lógico: se llena deleted_at y se conserva el historial.
        $persona->delete();

        return redirect()->route('personas.index')->with('ok', "Persona {$persona->nombre_completo} eliminada.");
    }

    private function validar(Request $request): array
    {
        foreach (['nombres', 'apellido_paterno', 'apellido_materno', 'direccion'] as $campo) {
            if ($request->filled($campo)) {
                $request->merge([$campo => preg_replace('/\s+/', ' ', trim($request->input($campo)))]);
            }
        }

        $datos = $request->validate([
            'tipo_persona_id' => ['required', 'integer', Rule::exists('personas_tipo', 'id')],
            'nombres' => ['required', 'string', 'max:100'],
            'apellido_paterno' => ['nullable', 'string', 'max:80'],
            'apellido_materno' => ['nullable', 'string', 'max:80'],
            'fecha_nacimiento' => ['nullable', 'date', 'before_or_equal:today'],
            'sexo' => ['nullable', Rule::in(['M', 'F', 'OTRO'])],
            'telefono' => ['nullable', 'string', 'max:30'],
            'celular' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:150'],
            'direccion' => ['nullable', 'string', 'max:250'],
            'distrito' => ['nullable', 'string', 'max:80'],
            'grado_instruccion' => ['nullable', Rule::in(array_keys(Persona::GRADOS))],
            'profesion' => ['nullable', 'string', 'max:100'],
            'emergencia_nombre' => ['nullable', 'string', 'max:150'],
            'emergencia_celular' => ['nullable', 'string', 'max:30'],
            'fecha_conversion' => ['nullable', 'date', 'before_or_equal:today'],
            'bautizado' => ['nullable', Rule::in([0, 1])],
            'fecha_bautismo' => ['nullable', 'date', 'before_or_equal:today'],
            'observaciones' => ['nullable', 'string', 'max:2000'],
            'estado' => ['required', Rule::in([0, 1])],
            'ministerios' => ['nullable', 'array'],
            'ministerios.*' => ['integer', Rule::exists('ministerios', 'id')],
        ], [
            'before_or_equal' => 'La :attribute no puede ser una fecha futura.',
        ], [
            'tipo_persona_id' => 'tipo de persona',
            'apellido_paterno' => 'apellido paterno',
            'apellido_materno' => 'apellido materno',
            'fecha_nacimiento' => 'fecha de nacimiento',
            'telefono' => 'teléfono',
            'email' => 'correo',
            'direccion' => 'dirección',
            'grado_instruccion' => 'grado de instrucción',
            'profesion' => 'profesión',
            'emergencia_nombre' => 'contacto de emergencia',
            'emergencia_celular' => 'celular de emergencia',
            'fecha_conversion' => 'fecha de conversión',
            'fecha_bautismo' => 'fecha de bautismo',
        ]);

        $datos['estado'] = (int) $datos['estado'];
        // Con fecha de bautismo, está bautizado; sin bautizar, no hay fecha
        $datos['bautizado'] = ! empty($datos['fecha_bautismo']) ? 1 : (int) ($datos['bautizado'] ?? 0);
        if (! $datos['bautizado']) {
            $datos['fecha_bautismo'] = null;
        }
        $datos['ministerios'] = array_map('intval', $datos['ministerios'] ?? []);

        return $datos;
    }

    /**
     * Revisa las filas del Excel (leídas en el navegador) y devuelve qué se va a cargar.
     */
    public function importarRevisar(Request $request, ImportadorPersonas $importador)
    {
        $revision = $importador->revisar($this->filasDeImportacion($request));
        $conError = collect($revision)->filter(fn ($f) => ! empty($f['errores']))->count();

        return response()->json([
            'filas' => $revision,
            'total' => count($revision),
            'correctas' => count($revision) - $conError,
            'con_error' => $conError,
        ]);
    }

    /**
     * Guarda las filas correctas. Las que tienen errores se omiten.
     */
    public function importar(Request $request, ImportadorPersonas $importador)
    {
        $guardadas = $importador->importar($this->filasDeImportacion($request));

        session()->flash('ok', "Se importaron {$guardadas} persona(s) desde Excel.");

        return response()->json(['guardadas' => $guardadas]);
    }

    private function filasDeImportacion(Request $request): array
    {
        $request->validate([
            'filas' => ['required', 'array', 'min:1', 'max:' . ImportadorPersonas::MAX_FILAS],
            'filas.*' => ['array'],
        ], [
            'filas.required' => 'El archivo no tiene filas con datos.',
            'filas.max' => 'Máximo ' . ImportadorPersonas::MAX_FILAS . ' filas por archivo.',
        ]);

        return $request->input('filas');
    }

    /** Ministerios activos, más los que la persona ya tiene aunque estén inactivos. */
    private function ministeriosActivos(array $actuales = [])
    {
        return Ministerio::query()
            ->where('estado', 1)
            ->when($actuales, fn ($q) => $q->orWhereIn('id', $actuales))
            ->orderBy('nombre')
            ->get();
    }

    /** Tipos activos, más el tipo actual de la persona aunque esté inactivo. */
    private function tiposActivos(?int $actual = null)
    {
        return TipoPersona::query()
            ->where('estado', 1)
            ->when($actual, fn ($q) => $q->orWhere('id', $actual))
            ->orderBy('nombre')
            ->get();
    }
}
