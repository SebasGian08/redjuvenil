<?php

namespace App\Http\Controllers;

use App\Models\CensoRegistro;
use App\Models\TipoPersona;
use App\Services\GestionCenso;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/** Verificación de los registros del censo antes de pasarlos a personas. */
class CensoRegistroController extends Controller
{
    public function __construct(private GestionCenso $censo)
    {
        // Aprobar crea personas: se pide el mismo permiso
        $this->middleware('can:personas.crear');
    }

    public function index(Request $request)
    {
        $q = trim((string) $request->query('q'));
        $estados = [CensoRegistro::PENDIENTE, CensoRegistro::APROBADO, CensoRegistro::RECHAZADO];
        $estado = in_array($request->query('estado'), $estados, true) ? $request->query('estado') : CensoRegistro::PENDIENTE;

        return view('censo.index', [
            'registros' => CensoRegistro::with(['revisor', 'ministerio'])
                ->where('estado', $estado)
                ->when($q !== '', fn ($query) => $query->where(fn ($w) => $w
                    ->where(DB::raw("CONCAT_WS(' ', nombres, apellido_paterno, apellido_materno)"), 'like', "%{$q}%")
                    ->orWhere('celular', 'like', "%{$q}%")))
                ->orderBy('created_at', $estado === CensoRegistro::PENDIENTE ? 'asc' : 'desc')
                ->orderBy('id')
                ->paginate(20)
                ->withQueryString(),
            'totales' => CensoRegistro::groupBy('estado')->selectRaw('estado, COUNT(*) AS total')->pluck('total', 'estado'),
            'estados' => $estados,
            'estado' => $estado,
            'q' => $q,
        ]);
    }

    public function show(CensoRegistro $registro)
    {
        $tipos = TipoPersona::where('estado', 1)->orderBy('nombre')->get();

        return view('censo.revisar', [
            'registro' => $registro->load(['persona', 'revisor']),
            'coincidencias' => $registro->estado === CensoRegistro::APROBADO ? collect() : $this->censo->coincidencias($registro),
            'redes' => $this->censo->redes(),
            'tipos' => $tipos,
            'tipoInicial' => ($tipos->firstWhere('nombre', 'ASISTENTE') ?? $tipos->firstWhere('nombre', 'MIEMBRO'))?->id,
        ]);
    }

    public function aprobar(Request $request, CensoRegistro $registro)
    {
        $datos = $this->censo->validar($request);
        $destino = $request->validate([
            'persona_id' => ['present', 'nullable', 'integer', Rule::exists('personas', 'id')->whereNull('deleted_at')],
            'tipo_persona_id' => ['nullable', 'required_without:persona_id', 'integer', Rule::exists('personas_tipo', 'id')->where('estado', 1)],
        ], [
            'persona_id.present' => 'Indica si es una persona nueva o una que ya está registrada.',
            'tipo_persona_id.required_without' => 'Elige el tipo de persona.',
        ], ['persona_id' => 'persona', 'tipo_persona_id' => 'tipo de persona']);

        $personaId = $destino['persona_id'] ? (int) $destino['persona_id'] : null;
        if ($personaId) {
            $this->authorize('personas.editar');
        }

        $persona = $this->censo->aprobar(
            $registro, $datos, $personaId, (int) ($destino['tipo_persona_id'] ?? 0) ?: null, $request->user()->id
        );

        return redirect()->route('censo.registros.index')
            ->with('ok', "{$persona->nombre_completo}: " . ($personaId ? 'datos actualizados en Personas.' : 'agregado(a) a Personas.'));
    }

    public function rechazar(Request $request, CensoRegistro $registro)
    {
        $datos = $request->validate(['motivo_rechazo' => ['nullable', 'string', 'max:250']], [], ['motivo_rechazo' => 'motivo']);
        $this->censo->rechazar($registro, $datos['motivo_rechazo'] ?? null, $request->user()->id);

        return redirect()->route('censo.registros.index')->with('ok', "Registro de {$registro->nombre_completo} rechazado.");
    }
}
