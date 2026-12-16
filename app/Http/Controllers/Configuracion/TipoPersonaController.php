<?php

namespace App\Http\Controllers\Configuracion;

use App\Http\Controllers\Controller;
use App\Models\Persona;
use App\Models\TipoPersona;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class TipoPersonaController extends Controller
{
    public function __construct()
    {
        $this->middleware('can:tipos_persona.ver')->only('index');
        $this->middleware('can:tipos_persona.crear')->only('create', 'store');
        $this->middleware('can:tipos_persona.editar')->only('edit', 'update');
        $this->middleware('can:tipos_persona.eliminar')->only('destroy');
    }

    public function index(Request $request)
    {
        $q = trim((string) $request->query('q'));

        $tipos = TipoPersona::query()
            ->withCount('personas')
            ->when($q !== '', fn ($query) => $query->where(function ($w) use ($q) {
                $w->where('nombre', 'like', "%{$q}%")->orWhere('descripcion', 'like', "%{$q}%");
            }))
            ->orderBy('nombre')
            ->paginate(15)
            ->withQueryString();

        return view('configuracion.tipos-persona.index', compact('tipos', 'q'));
    }

    public function create()
    {
        return view('configuracion.tipos-persona.form', ['tipo' => new TipoPersona(['estado' => 1])]);
    }

    public function store(Request $request)
    {
        $tipo = TipoPersona::create($this->validar($request));

        return redirect()->route('tipos-persona.index')->with('ok', "Tipo de persona {$tipo->nombre} creado.");
    }

    public function edit(TipoPersona $tipoPersona)
    {
        return view('configuracion.tipos-persona.form', ['tipo' => $tipoPersona]);
    }

    public function update(Request $request, TipoPersona $tipoPersona)
    {
        $tipoPersona->update($this->validar($request, $tipoPersona));

        return redirect()->route('tipos-persona.index')->with('ok', "Tipo de persona {$tipoPersona->nombre} actualizado.");
    }

    public function destroy(TipoPersona $tipoPersona)
    {
        // Cuenta también las personas eliminadas, porque siguen referenciando el tipo.
        $usadas = Persona::withTrashed()->where('tipo_persona_id', $tipoPersona->id)->count();

        if ($usadas > 0) {
            return back()->with('error', "El tipo {$tipoPersona->nombre} está asignado a {$usadas} persona(s). Desactívalo en lugar de eliminarlo.");
        }

        $tipoPersona->delete();

        return redirect()->route('tipos-persona.index')->with('ok', "Tipo de persona {$tipoPersona->nombre} eliminado.");
    }

    private function validar(Request $request, ?TipoPersona $tipo = null): array
    {
        $request->merge(['nombre' => mb_strtoupper(trim((string) $request->input('nombre')))]);

        $datos = $request->validate([
            'nombre' => ['required', 'string', 'max:50', Rule::unique('personas_tipo', 'nombre')->ignore($tipo?->id)],
            'descripcion' => ['nullable', 'string', 'max:200'],
            'estado' => ['required', Rule::in([0, 1])],
        ], [], [
            'descripcion' => 'descripción',
        ]);

        $datos['estado'] = (int) $datos['estado'];

        return $datos;
    }
}
