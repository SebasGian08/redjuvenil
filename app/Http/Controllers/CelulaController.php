<?php

namespace App\Http\Controllers;

use App\Models\Celula;
use App\Models\CelulaHistorial;
use App\Models\CelulaIntegrante;
use App\Models\CelulaResponsable;
use App\Models\CelulaResponsableHistorial;
use App\Models\Ministerio;
use App\Models\Persona;
use App\Services\GestionCelulas;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class CelulaController extends Controller
{
    private const ACCIONES_MOVIMIENTO = [
        'agregarIntegrante', 'retirarIntegrante', 'trasladarIntegrante', 'asignarResponsable', 'quitarResponsable',
    ];

    public function __construct(private GestionCelulas $gestion)
    {
        $this->middleware('can:celulas.ver')->only('index', 'show', 'historial');
        $this->middleware('can:celulas.crear')->only('create', 'store');
        $this->middleware('can:celulas.editar')->only(array_merge(['edit', 'update'], self::ACCIONES_MOVIMIENTO));
        $this->middleware('can:celulas.eliminar')->only('destroy');
    }

    // ------------------------------------------------------------------
    // Mantenimiento
    // ------------------------------------------------------------------

    public function index(Request $request)
    {
        $q = trim((string) $request->query('q'));
        $ministerioId = $request->query('ministerio');
        $estado = $request->query('estado');
        $integrantes = (string) $request->query('integrantes'); // '' | con | sin

        // Vista elegida: lista o tarjetas. Se recuerda en la sesión.
        if (in_array($request->query('vista'), ['lista', 'tarjetas'], true)) {
            session(['celulas.vista' => $request->query('vista')]);
        }
        $vista = session('celulas.vista', 'lista');

        $relaciones = ['ministerio', 'responsablesActivos.persona'];
        if ($vista === 'tarjetas') {
            $relaciones[] = 'integrantesActivos.persona.tipo';
        }

        $celulas = Celula::query()
            ->with($relaciones)
            ->withCount('integrantesActivos')
            ->when($q !== '', fn ($query) => $query->where(function ($w) use ($q) {
                $w->where('codigo', 'like', "%{$q}%")->orWhere('nombre', 'like', "%{$q}%");
            }))
            ->when($ministerioId, fn ($query) => $query->where('ministerio_id', $ministerioId))
            ->when($estado !== null && $estado !== '', fn ($query) => $query->where('estado', (int) $estado))
            ->when($integrantes === 'con', fn ($query) => $query->has('integrantesActivos'))
            ->when($integrantes === 'sin', fn ($query) => $query->doesntHave('integrantesActivos'))
            ->orderBy('codigo')
            ->paginate($vista === 'tarjetas' ? 24 : 15)
            ->withQueryString();

        return view('celulas.index', [
            'celulas' => $celulas,
            'vista' => $vista,
            'q' => $q,
            'ministerioId' => $ministerioId,
            'estado' => $estado,
            'integrantes' => $integrantes,
            'ministerios' => Ministerio::orderBy('nombre')->get(),
            'personasAgregar' => $vista === 'tarjetas' && $request->user()->can('celulas.editar')
                ? $this->personasParaAgregar()
                : [],
        ]);
    }

    /** Personas activas para "Añadir persona" en las tarjetas: con sus ministerios, su célula actual y las células donde tienen cargo. */
    private function personasParaAgregar(): array
    {
        return Persona::query()
            ->where('estado', 1)
            ->has('ministeriosActivos')
            ->with(['ministeriosActivos', 'celulasActuales.celula', 'cargosCelula'])
            ->orderBy('nombres')->orderBy('apellido_paterno')
            ->get()
            ->map(function (Persona $p) {
                $celula = $p->celulasActuales->first()?->celula;

                return [
                    'id' => $p->id,
                    'nombre' => $p->nombre_completo,
                    'ministerios' => $p->ministeriosActivos->pluck('id')->all(),
                    'celula_id' => $celula?->id,
                    'celula' => $celula?->nombre,
                    'cargos' => $p->cargosCelula->pluck('celula_id')->all(),
                ];
            })
            ->values()
            ->all();
    }

    public function create()
    {
        return view('celulas.form', [
            'celula' => new Celula(['estado' => 1]),
            'ministerios' => $this->ministeriosActivos(),
        ]);
    }

    public function store(Request $request)
    {
        $datos = $this->validar($request);

        $celula = DB::transaction(function () use ($datos) {
            $datos['codigo'] = $this->siguienteCodigo((int) $datos['ministerio_id']);
            return Celula::create($datos);
        });

        return redirect()->route('celulas.show', $celula)->with('ok', "Célula {$celula->codigo} — {$celula->nombre} creada. Ahora agrega sus tutores e integrantes.");
    }

    public function show(Celula $celula)
    {
        $celula->load(['ministerio', 'responsablesActivos.persona']);

        $integrantes = $celula->integrantesActivos()
            ->with('persona.tipo')
            ->get()
            ->sortBy(fn ($i) => $i->persona?->nombre_completo)
            ->values();

        // Personas activas con su célula actual (para agregar integrantes y asignar responsables)
        $personas = Persona::query()
            ->where('estado', 1)
            ->orderBy('nombres')->orderBy('apellido_paterno')
            ->get(['id', 'nombres', 'apellido_paterno', 'apellido_materno']);

        // Para integrantes solo se ofrecen personas del ministerio de la célula
        $idsDelMinisterio = $this->idsDelMinisterio($celula);

        $celulaDePersona = CelulaIntegrante::query()
            ->where('estado', 1)->whereNull('fecha_fin')
            ->with('celula:id,codigo,nombre')
            ->get()
            ->mapWithKeys(fn ($i) => [$i->persona_id => $i->celula]);

        $otrasCelulas = Celula::where('estado', 1)->where('id', '!=', $celula->id)->orderBy('codigo')->get(['id', 'codigo', 'nombre']);

        return view('celulas.show', [
            'celula' => $celula,
            'responsables' => $this->responsablesPorCargo($celula),
            'integrantes' => $integrantes,
            'personas' => $personas,
            'personasMinisterio' => $personas->whereIn('id', $idsDelMinisterio)->values(),
            'celulaDePersona' => $celulaDePersona,
            'otrasCelulas' => $otrasCelulas,
        ]);
    }

    public function edit(Celula $celula)
    {
        return view('celulas.form', [
            'celula' => $celula,
            'ministerios' => $this->ministeriosActivos($celula->ministerio_id),
        ]);
    }

    public function update(Request $request, Celula $celula)
    {
        $celula->update($this->validar($request));

        return redirect()->route('celulas.show', $celula)->with('ok', "Célula {$celula->nombre} actualizada.");
    }

    public function destroy(Celula $celula)
    {
        $integrantes = $celula->integrantesActivos()->count();
        $responsables = $celula->responsablesActivos()->count();

        if ($integrantes > 0 || $responsables > 0) {
            return back()->with('error', "La célula {$celula->nombre} tiene {$integrantes} integrante(s) y {$responsables} responsable(s) activos. Retíralos o trasládalos antes de eliminarla.");
        }

        // Borrado lógico: se conserva el historial.
        $celula->delete();

        return redirect()->route('celulas.index')->with('ok', "Célula {$celula->nombre} eliminada.");
    }

    // ------------------------------------------------------------------
    // Integrantes
    // ------------------------------------------------------------------

    public function agregarIntegrante(Request $request, Celula $celula)
    {
        $datos = $request->validate([
            'persona_id' => ['required', 'integer', Rule::exists('personas', 'id')->where('estado', 1)->whereNull('deleted_at')],
            'fecha' => ['required', 'date', 'before_or_equal:today'],
            'observaciones' => ['nullable', 'string', 'max:250'],
        ], [], ['persona_id' => 'persona']);

        $persona = Persona::findOrFail($datos['persona_id']);

        if (! in_array($persona->id, $this->idsDelMinisterio($celula), true)) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'persona_id' => "{$persona->nombre_completo} no pertenece al ministerio {$celula->ministerio?->nombre}. Asígnale el ministerio en Personas.",
            ]);
        }

        $accion = $this->gestion->agregarIntegrante($celula, $persona, $datos['fecha'], $datos['observaciones'] ?? null);

        $texto = match ($accion) {
            'TRASLADO' => 'trasladado(a) a esta célula',
            'REINGRESO' => 'reingresado(a)',
            default => 'agregado(a)',
        };

        return back()->with('ok', "{$persona->nombre_completo} {$texto}.");
    }

    public function retirarIntegrante(Request $request, Celula $celula, CelulaIntegrante $integrante)
    {
        $this->verificarIntegranteActivo($celula, $integrante);
        $datos = $this->validarMovimiento($request);

        $this->gestion->retirar($integrante, $datos['fecha'], $datos['motivo'] ?? null);

        return back()->with('ok', "{$integrante->persona->nombre_completo} fue retirado(a) de la célula.");
    }

    public function trasladarIntegrante(Request $request, Celula $celula, CelulaIntegrante $integrante)
    {
        $this->verificarIntegranteActivo($celula, $integrante);
        $datos = $this->validarMovimiento($request, [
            'celula_destino_id' => ['required', 'integer', Rule::exists('celulas', 'id')->where('estado', 1)->whereNull('deleted_at')],
        ]);

        $destino = Celula::findOrFail($datos['celula_destino_id']);
        $this->gestion->trasladar($integrante, $destino, $datos['fecha'], $datos['motivo'] ?? null);

        return back()->with('ok', "{$integrante->persona->nombre_completo} fue trasladado(a) a {$destino->nombre}.");
    }

    // ------------------------------------------------------------------
    // Responsables (tutores y timoneos)
    // ------------------------------------------------------------------

    public function asignarResponsable(Request $request, Celula $celula)
    {
        $datos = $this->validarMovimiento($request, [
            'cargo' => ['required', Rule::in(array_keys(Celula::CARGOS))],
            'persona_id' => ['required', 'integer', Rule::exists('personas', 'id')->where('estado', 1)->whereNull('deleted_at')],
            'reemplaza_id' => ['nullable', 'integer'],
        ]);

        $reemplaza = null;
        if (! empty($datos['reemplaza_id'])) {
            $reemplaza = CelulaResponsable::findOrFail($datos['reemplaza_id']);
            $this->verificarResponsableActivo($celula, $reemplaza);
            $datos['cargo'] = $reemplaza->cargo;
        }

        $persona = Persona::findOrFail($datos['persona_id']);
        $this->gestion->asignarResponsable($celula, $datos['cargo'], $persona, $datos['fecha'], $datos['motivo'] ?? null, $reemplaza);

        $cargo = mb_strtolower(Celula::CARGOS[$datos['cargo']][0]);
        $texto = $reemplaza
            ? "{$persona->nombre_completo} reemplaza a {$reemplaza->persona->nombre_completo} como {$cargo}."
            : "{$persona->nombre_completo} agregado(a) como {$cargo}.";

        return back()->with('ok', $texto);
    }

    public function quitarResponsable(Request $request, Celula $celula, CelulaResponsable $responsable)
    {
        $this->verificarResponsableActivo($celula, $responsable);
        $datos = $this->validarMovimiento($request);

        $this->gestion->quitarResponsable($responsable, $datos['fecha'], $datos['motivo'] ?? null);

        return back()->with('ok', "{$responsable->persona->nombre_completo} ya no es " . mb_strtolower($responsable->puesto) . ' de la célula.');
    }

    /** Ids de las personas que pertenecen actualmente al ministerio de la célula. */
    private function idsDelMinisterio(Celula $celula): array
    {
        return DB::table('persona_ministerio')
            ->where('ministerio_id', $celula->ministerio_id)
            ->where('estado', 1)
            ->whereNull('fecha_fin')
            ->pluck('persona_id')
            ->map(fn ($id) => (int) $id)
            ->all();
    }

    private function verificarResponsableActivo(Celula $celula, CelulaResponsable $responsable): void
    {
        abort_unless($responsable->celula_id === $celula->id && $responsable->estado === 1 && ! $responsable->fecha_fin, 404);
    }

    // ------------------------------------------------------------------
    // Historial general de movimientos
    // ------------------------------------------------------------------

    public function historial(Request $request)
    {
        $vista = $request->query('vista') === 'responsables' ? 'responsables' : 'integrantes';
        $q = trim((string) $request->query('q'));
        $accion = (string) $request->query('accion');
        $cargo = (string) $request->query('cargo');
        $celulaId = $request->query('celula');
        $desde = $request->query('desde');
        $hasta = $request->query('hasta');

        $porNombre = fn ($query) => $query->whereHas('persona', fn ($p) => $p->withTrashed()
            ->whereRaw("CONCAT_WS(' ', nombres, apellido_paterno, apellido_materno) like ?", ["%{$q}%"]));

        $comun = [
            'vista' => $vista,
            'q' => $q,
            'accion' => $accion,
            'cargo' => $cargo,
            'celulaId' => $celulaId,
            'desde' => $desde,
            'hasta' => $hasta,
            'celulas' => Celula::withTrashed()->orderBy('codigo')->get(['id', 'codigo', 'nombre']),
        ];

        // Tutores y timoneos que dejaron el cargo
        if ($vista === 'responsables') {
            $responsables = CelulaResponsableHistorial::query()
                ->with(['persona', 'celula', 'usuario'])
                ->when($q !== '', $porNombre)
                ->when($cargo !== '', fn ($query) => $query->where('cargo', $cargo))
                ->when($celulaId, fn ($query) => $query->where('celula_id', $celulaId))
                ->when($desde, fn ($query) => $query->whereDate('fecha_fin', '>=', $desde))
                ->when($hasta, fn ($query) => $query->whereDate('fecha_fin', '<=', $hasta))
                ->latest('fecha_fin')->latest('id')
                ->paginate(25)
                ->withQueryString();

            return view('celulas.historial', $comun + ['registros' => $responsables]);
        }

        $movimientos = CelulaHistorial::query()
            ->with(['persona', 'celulaAnterior', 'celulaNueva', 'usuario'])
            ->when($q !== '', $porNombre)
            ->when($accion !== '', fn ($query) => $query->where('tipo_accion', $accion))
            ->when($celulaId, fn ($query) => $query->where(fn ($w) => $w->where('celula_anterior_id', $celulaId)->orWhere('celula_nueva_id', $celulaId)))
            ->when($desde, fn ($query) => $query->whereDate('fecha_movimiento', '>=', $desde))
            ->when($hasta, fn ($query) => $query->whereDate('fecha_movimiento', '<=', $hasta))
            ->latest('fecha_movimiento')->latest('id')
            ->paginate(25)
            ->withQueryString();

        return view('celulas.historial', $comun + ['registros' => $movimientos]);
    }

    // ------------------------------------------------------------------

    /** El código no se recibe del formulario: se genera al crear y no cambia después. */
    private function validar(Request $request): array
    {
        $request->merge([
            'nombre' => preg_replace('/\s+/', ' ', trim((string) $request->input('nombre'))),
        ]);

        $datos = $request->validate([
            'ministerio_id' => ['required', 'integer', Rule::exists('ministerios', 'id')],
            'nombre' => ['required', 'string', 'max:100'],
            'estado' => ['required', Rule::in([0, 1])],
        ], [], [
            'ministerio_id' => 'ministerio',
        ]);

        $datos['estado'] = (int) $datos['estado'];

        return $datos;
    }

    /**
     * Siguiente código para el ministerio: CODIGO-01, CODIGO-02...
     * Cuenta también las células eliminadas para no reutilizar números.
     */
    private function siguienteCodigo(int $ministerioId): string
    {
        $prefijo = Ministerio::whereKey($ministerioId)->value('codigo') . '-';

        $usados = Celula::withTrashed()
            ->where('codigo', 'like', str_replace(['%', '_'], ['\%', '\_'], $prefijo) . '%')
            ->lockForUpdate()
            ->pluck('codigo');

        $maximo = $usados
            ->map(fn ($c) => substr($c, strlen($prefijo)))
            ->filter(fn ($n) => ctype_digit($n))
            ->map(fn ($n) => (int) $n)
            ->max() ?? 0;

        return $prefijo . str_pad((string) ($maximo + 1), 2, '0', STR_PAD_LEFT);
    }

    private function validarMovimiento(Request $request, array $extra = []): array
    {
        return $request->validate(array_merge([
            'fecha' => ['required', 'date', 'before_or_equal:today'],
            'motivo' => ['nullable', 'string', 'max:250'],
        ], $extra), [], [
            'celula_destino_id' => 'célula de destino',
            'persona_id' => 'persona',
        ]);
    }

    private function verificarIntegranteActivo(Celula $celula, CelulaIntegrante $integrante): void
    {
        abort_unless($integrante->celula_id === $celula->id && $integrante->estado === 1 && ! $integrante->fecha_fin, 404);
    }

    /** Responsables activos agrupados por cargo: LIDER => [...], TIMONEO => [...] */
    private function responsablesPorCargo(Celula $celula): array
    {
        $porCargo = [];
        foreach (array_keys(Celula::CARGOS) as $cargo) {
            $porCargo[$cargo] = $celula->responsablesActivos
                ->where('cargo', $cargo)
                ->sortBy([['numero', 'asc'], ['id', 'asc']])
                ->values();
        }

        return $porCargo;
    }

    private function ministeriosActivos(?int $actual = null)
    {
        return Ministerio::query()
            ->where('estado', 1)
            ->when($actual, fn ($q) => $q->orWhere('id', $actual))
            ->orderBy('nombre')
            ->get();
    }
}
