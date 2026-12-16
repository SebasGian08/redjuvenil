<?php

namespace App\Http\Controllers;

use App\Models\Celula;
use App\Models\CelulaIntegrante;
use App\Models\Persona;
use App\Models\Seguimiento;
use App\Models\TipoContacto;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Seguimiento de integrantes de células.
 * Cada tutor o timoneo ve y registra solo lo de sus células;
 * el administrador (o quien tenga seguimientos.todas) ve todas.
 */
class SeguimientoController extends Controller
{
    /** Días sin contacto para marcar a un integrante como "pendiente". */
    public const DIAS_AL_DIA = 7;
    public const DIAS_ATENCION = 14;

    public function __construct()
    {
        $this->middleware('can:seguimientos.ver')->only('index', 'registros', 'persona');
        $this->middleware('can:seguimientos.crear')->only('store');
        $this->middleware('can:seguimientos.editar')->only('update');
        $this->middleware('can:seguimientos.eliminar')->only('destroy');
    }

    /** Integrantes de la célula elegida con su último contacto. */
    public function index(Request $request)
    {
        $celulas = $this->celulasPermitidas();
        $celula = $celulas->firstWhere('id', (int) $request->query('celula')) ?? $celulas->first();

        $integrantes = collect();
        $resumen = ['total' => 0, 'al_dia' => 0, 'atencion' => 0, 'pendiente' => 0, 'mes' => 0];

        if ($celula) {
            $ultimos = Seguimiento::query()
                ->where('celula_id', $celula->id)
                ->select('persona_id', DB::raw('MAX(fecha_contacto) as ultimo'), DB::raw('COUNT(*) as total'))
                ->groupBy('persona_id')
                ->get()
                ->keyBy('persona_id');

            $tipoUltimo = Seguimiento::query()
                ->with('tipo:id,nombre')
                ->where('celula_id', $celula->id)
                ->orderByDesc('fecha_contacto')->orderByDesc('id')
                ->get(['id', 'persona_id', 'tipo_contacto_id', 'fecha_contacto'])
                ->unique('persona_id')
                ->keyBy('persona_id');

            $integrantes = $celula->integrantesActivos()
                ->with('persona')
                ->get()
                ->map(function (CelulaIntegrante $i) use ($ultimos, $tipoUltimo) {
                    $u = $ultimos[$i->persona_id] ?? null;
                    $i->ultimo_contacto = $u ? \Carbon\Carbon::parse($u->ultimo) : null;
                    $i->total_contactos = $u ? (int) $u->total : 0;
                    $i->tipo_ultimo = $tipoUltimo[$i->persona_id]->tipo->nombre ?? null;
                    $i->dias_sin_contacto = $i->ultimo_contacto ? (int) $i->ultimo_contacto->diffInDays(today()) : null;
                    $i->semaforo = self::semaforo($i->dias_sin_contacto);

                    return $i;
                })
                // Primero los que llevan más tiempo sin contacto
                ->sortBy([fn ($a, $b) => ($b->dias_sin_contacto ?? PHP_INT_MAX) <=> ($a->dias_sin_contacto ?? PHP_INT_MAX)])
                ->values();

            $resumen = [
                'total' => $integrantes->count(),
                'al_dia' => $integrantes->where('semaforo', 'success')->count(),
                'atencion' => $integrantes->where('semaforo', 'warning')->count(),
                'pendiente' => $integrantes->whereIn('semaforo', ['danger', 'secondary'])->count(),
                'mes' => Seguimiento::where('celula_id', $celula->id)
                    ->whereBetween('fecha_contacto', [now()->startOfMonth()->toDateString(), now()->toDateString()])->count(),
            ];
        }

        return view('seguimiento.index', [
            'celulas' => $celulas,
            'celula' => $celula,
            'integrantes' => $integrantes,
            'resumen' => $resumen,
            'tipos' => $this->tiposActivos(),
        ]);
    }

    /** Todos los registros de seguimiento, con filtros. */
    public function registros(Request $request)
    {
        $celulas = $this->celulasPermitidas(true);
        $ids = $celulas->pluck('id');

        $celulaId = $request->query('celula');
        $tipoId = $request->query('tipo');
        $q = trim((string) $request->query('q'));
        $desde = $request->query('desde');
        $hasta = $request->query('hasta');
        $conOracion = $request->boolean('oracion');

        $registros = Seguimiento::query()
            ->with(['persona', 'celula', 'tipo', 'responsable', 'usuario'])
            ->whereIn('celula_id', $ids)
            ->when($celulaId, fn ($w) => $w->where('celula_id', $celulaId))
            ->when($tipoId, fn ($w) => $w->where('tipo_contacto_id', $tipoId))
            ->when($q !== '', fn ($w) => $w->whereHas('persona', fn ($p) => $p->withTrashed()
                ->whereRaw("CONCAT_WS(' ', nombres, apellido_paterno, apellido_materno) like ?", ["%{$q}%"])))
            ->when($desde, fn ($w) => $w->whereDate('fecha_contacto', '>=', $desde))
            ->when($hasta, fn ($w) => $w->whereDate('fecha_contacto', '<=', $hasta))
            ->when($conOracion, fn ($w) => $w->whereNotNull('oracion')->where('oracion', '!=', ''))
            ->orderByDesc('fecha_contacto')->orderByDesc('id')
            ->paginate(20)
            ->withQueryString();

        return view('seguimiento.registros', [
            'registros' => $registros,
            'celulas' => $celulas,
            'tipos' => TipoContacto::orderBy('nombre')->get(),
            'tiposActivos' => $this->tiposActivos(),
            'celulaId' => $celulaId,
            'tipoId' => $tipoId,
            'q' => $q,
            'desde' => $desde,
            'hasta' => $hasta,
            'conOracion' => $conOracion,
        ]);
    }

    /** Historial de seguimiento de un integrante dentro de una célula. */
    public function persona(Celula $celula, Persona $persona)
    {
        $this->verificarCelula($celula);

        $integracion = CelulaIntegrante::query()
            ->where('celula_id', $celula->id)
            ->where('persona_id', $persona->id)
            ->latest('fecha_inicio')
            ->first();
        abort_unless($integracion, 404);

        $registros = Seguimiento::query()
            ->with(['tipo', 'responsable', 'usuario'])
            ->where('celula_id', $celula->id)
            ->where('persona_id', $persona->id)
            ->orderByDesc('fecha_contacto')->orderByDesc('id')
            ->get();

        return view('seguimiento.persona', [
            'celula' => $celula->load('ministerio'),
            'persona' => $persona->load('tipo'),
            'integracion' => $integracion,
            'esIntegranteActual' => $integracion->estado === 1 && ! $integracion->fecha_fin,
            'registros' => $registros,
            'tipos' => $this->tiposActivos(),
        ]);
    }

    public function store(Request $request)
    {
        $datos = $this->validar($request);
        $celula = Celula::findOrFail($datos['celula_id']);
        $this->verificarCelula($celula);

        $esIntegrante = $celula->integrantesActivos()->where('persona_id', $datos['persona_id'])->exists();
        if (! $esIntegrante) {
            throw ValidationException::withMessages(['persona_id' => 'La persona no es integrante actual de esta célula.']);
        }

        $seguimiento = Seguimiento::create($datos + [
            'responsable_persona_id' => Auth::user()->persona_id,
            'usuario_registro_id' => Auth::id(),
        ]);

        return back()->with('ok', "Seguimiento de {$seguimiento->persona->nombre_completo} registrado.");
    }

    public function update(Request $request, Seguimiento $seguimiento)
    {
        $this->verificarAutor($seguimiento);
        $datos = $this->validar($request, $seguimiento);

        $seguimiento->update($datos);

        return back()->with('ok', 'Seguimiento actualizado.');
    }

    public function destroy(Seguimiento $seguimiento)
    {
        $this->verificarAutor($seguimiento);
        $seguimiento->delete();

        return back()->with('ok', 'Seguimiento eliminado.');
    }

    // ------------------------------------------------------------------

    /** Color según días sin contacto. */
    public static function semaforo(?int $dias): string
    {
        return match (true) {
            $dias === null => 'secondary',
            $dias <= self::DIAS_AL_DIA => 'success',
            $dias <= self::DIAS_ATENCION => 'warning',
            default => 'danger',
        };
    }

    private function validar(Request $request, ?Seguimiento $seguimiento = null): array
    {
        foreach (['detalle', 'oracion'] as $campo) {
            if ($request->has($campo)) {
                $request->merge([$campo => trim((string) $request->input($campo)) ?: null]);
            }
        }

        $reglas = [
            'tipo_contacto_id' => ['required', 'integer', Rule::exists('tipos_contacto', 'id')->where('estado', 1)],
            'fecha_contacto' => ['required', 'date', 'before_or_equal:today'],
            'detalle' => ['required', 'string', 'max:5000'],
            'oracion' => ['nullable', 'string', 'max:2000'],
        ];

        // Al editar no se cambia la célula ni la persona
        if (! $seguimiento) {
            $reglas['celula_id'] = ['required', 'integer', Rule::exists('celulas', 'id')];
            $reglas['persona_id'] = ['required', 'integer', Rule::exists('personas', 'id')];
        } elseif ((int) $request->input('tipo_contacto_id') === $seguimiento->tipo_contacto_id) {
            // Se conserva el tipo aunque ya esté inactivo
            $reglas['tipo_contacto_id'] = ['required', 'integer'];
        }

        return $request->validate($reglas, [
            'fecha_contacto.before_or_equal' => 'La fecha de contacto no puede ser futura.',
        ], [
            'tipo_contacto_id' => 'tipo de contacto',
            'fecha_contacto' => 'fecha de contacto',
            'oracion' => 'petición de oración',
            'persona_id' => 'integrante',
        ]);
    }

    /** Células que el usuario puede ver (activas, o también inactivas para el historial). */
    private function celulasPermitidas(bool $incluirInactivas = false)
    {
        return Celula::query()
            ->with('ministerio:id,codigo,nombre')
            ->whereIn('id', Auth::user()->idsCelulasSeguimiento())
            ->when(! $incluirInactivas, fn ($q) => $q->where('estado', 1))
            ->orderBy('codigo')
            ->get(['id', 'codigo', 'nombre', 'ministerio_id', 'estado']);
    }

    private function verificarCelula(Celula $celula): void
    {
        abort_unless(in_array($celula->id, Auth::user()->idsCelulasSeguimiento(), true), 403, 'No eres tutor ni timoneo de esta célula.');
    }

    /** Solo quien lo registró (o quien ve todo el seguimiento) puede editar o eliminar. */
    private function verificarAutor(Seguimiento $seguimiento): void
    {
        $usuario = Auth::user();
        $this->verificarCelula($seguimiento->celula);

        abort_unless(
            $usuario->veTodoElSeguimiento() || $seguimiento->usuario_registro_id === $usuario->id,
            403,
            'Solo quien registró el seguimiento puede modificarlo.'
        );
    }

    private function tiposActivos()
    {
        return TipoContacto::where('estado', 1)->orderBy('nombre')->get();
    }
}
