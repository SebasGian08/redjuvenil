<?php

namespace App\Http\Controllers\Configuracion;

use App\Http\Controllers\Controller;
use App\Models\Seguimiento;
use App\Models\TipoContacto;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class TipoContactoController extends Controller
{
    public function __construct()
    {
        $this->middleware('can:tipos_contacto.ver')->only('index');
        $this->middleware('can:tipos_contacto.crear')->only('create', 'store');
        $this->middleware('can:tipos_contacto.editar')->only('edit', 'update');
        $this->middleware('can:tipos_contacto.eliminar')->only('destroy');
    }

    public function index(Request $request)
    {
        $q = trim((string) $request->query('q'));

        $tipos = TipoContacto::query()
            ->withCount('seguimientos')
            ->when($q !== '', fn ($query) => $query->where(function ($w) use ($q) {
                $w->where('nombre', 'like', "%{$q}%")->orWhere('descripcion', 'like', "%{$q}%");
            }))
            ->orderBy('nombre')
            ->paginate(15)
            ->withQueryString();

        return view('configuracion.tipos-contacto.index', compact('tipos', 'q'));
    }

    public function create()
    {
        return view('configuracion.tipos-contacto.form', ['tipo' => new TipoContacto(['estado' => 1])]);
    }

    public function store(Request $request)
    {
        $tipo = TipoContacto::create($this->validar($request));

        return redirect()->route('tipos-contacto.index')->with('ok', "Tipo de contacto {$tipo->nombre} creado.");
    }

    public function edit(TipoContacto $tipoContacto)
    {
        return view('configuracion.tipos-contacto.form', ['tipo' => $tipoContacto]);
    }

    public function update(Request $request, TipoContacto $tipoContacto)
    {
        $tipoContacto->update($this->validar($request, $tipoContacto));

        return redirect()->route('tipos-contacto.index')->with('ok', "Tipo de contacto {$tipoContacto->nombre} actualizado.");
    }

    public function destroy(TipoContacto $tipoContacto)
    {
        $usadas = Seguimiento::where('tipo_contacto_id', $tipoContacto->id)->count();

        if ($usadas > 0) {
            return back()->with('error', "El tipo {$tipoContacto->nombre} se usó en {$usadas} seguimiento(s). Desactívalo en lugar de eliminarlo.");
        }

        $tipoContacto->delete();

        return redirect()->route('tipos-contacto.index')->with('ok', "Tipo de contacto {$tipoContacto->nombre} eliminado.");
    }

    private function validar(Request $request, ?TipoContacto $tipo = null): array
    {
        $request->merge(['nombre' => mb_strtoupper(trim((string) $request->input('nombre')))]);

        $datos = $request->validate([
            'nombre' => ['required', 'string', 'max:50', Rule::unique('tipos_contacto', 'nombre')->ignore($tipo?->id)],
            'descripcion' => ['nullable', 'string', 'max:200'],
            'estado' => ['required', Rule::in([0, 1])],
        ], [], [
            'descripcion' => 'descripción',
        ]);

        $datos['estado'] = (int) $datos['estado'];

        return $datos;
    }
}
