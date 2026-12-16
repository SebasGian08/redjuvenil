<?php

namespace App\Http\Controllers\Configuracion;

use App\Http\Controllers\Controller;
use App\Models\Ministerio;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class MinisterioController extends Controller
{
    public function __construct()
    {
        $this->middleware('can:ministerios.ver')->only('index');
        $this->middleware('can:ministerios.crear')->only('create', 'store');
        $this->middleware('can:ministerios.editar')->only('edit', 'update');
        $this->middleware('can:ministerios.eliminar')->only('destroy');
    }

    public function index(Request $request)
    {
        $q = trim((string) $request->query('q'));

        $ministerios = Ministerio::query()
            ->select('ministerios.*')
            ->selectSub(
                DB::table('celulas')->selectRaw('count(*)')
                    ->whereColumn('celulas.ministerio_id', 'ministerios.id')
                    ->whereNull('celulas.deleted_at'),
                'celulas_count'
            )
            ->selectSub(
                DB::table('persona_ministerio')->selectRaw('count(*)')
                    ->whereColumn('persona_ministerio.ministerio_id', 'ministerios.id')
                    ->where('persona_ministerio.estado', 1),
                'personas_count'
            )
            ->when($q !== '', fn ($query) => $query->where(function ($w) use ($q) {
                $w->where('codigo', 'like', "%{$q}%")
                  ->orWhere('nombre', 'like', "%{$q}%")
                  ->orWhere('descripcion', 'like', "%{$q}%");
            }))
            ->orderBy('nombre')
            ->paginate(15)
            ->withQueryString();

        return view('configuracion.ministerios.index', compact('ministerios', 'q'));
    }

    public function create()
    {
        return view('configuracion.ministerios.form', ['ministerio' => new Ministerio(['estado' => 1])]);
    }

    public function store(Request $request)
    {
        $ministerio = Ministerio::create($this->validar($request));

        return redirect()->route('ministerios.index')->with('ok', "Ministerio {$ministerio->nombre} creado.");
    }

    public function edit(Ministerio $ministerio)
    {
        return view('configuracion.ministerios.form', compact('ministerio'));
    }

    public function update(Request $request, Ministerio $ministerio)
    {
        $ministerio->update($this->validar($request, $ministerio));

        return redirect()->route('ministerios.index')->with('ok', "Ministerio {$ministerio->nombre} actualizado.");
    }

    public function destroy(Ministerio $ministerio)
    {
        // Se cuentan también las células eliminadas e integrantes históricos, porque siguen referenciando al ministerio.
        $celulas = DB::table('celulas')->where('ministerio_id', $ministerio->id)->count();
        $personas = DB::table('persona_ministerio')->where('ministerio_id', $ministerio->id)->count();

        if ($celulas > 0 || $personas > 0) {
            return back()->with('error', "El ministerio {$ministerio->nombre} tiene {$celulas} célula(s) y {$personas} persona(s) registradas. Desactívalo en lugar de eliminarlo.");
        }

        $ministerio->delete();

        return redirect()->route('ministerios.index')->with('ok', "Ministerio {$ministerio->nombre} eliminado.");
    }

    private function validar(Request $request, ?Ministerio $ministerio = null): array
    {
        $request->merge([
            'codigo' => mb_strtoupper(trim((string) $request->input('codigo'))),
            'nombre' => mb_strtoupper(trim((string) $request->input('nombre'))),
        ]);

        $datos = $request->validate([
            'codigo' => ['required', 'string', 'max:20', 'alpha_dash', Rule::unique('ministerios', 'codigo')->ignore($ministerio?->id)],
            'nombre' => ['required', 'string', 'max:100', Rule::unique('ministerios', 'nombre')->ignore($ministerio?->id)],
            'descripcion' => ['nullable', 'string', 'max:250'],
            'estado' => ['required', Rule::in([0, 1])],
        ], [], [
            'codigo' => 'código',
            'descripcion' => 'descripción',
        ]);

        $datos['estado'] = (int) $datos['estado'];

        return $datos;
    }
}
