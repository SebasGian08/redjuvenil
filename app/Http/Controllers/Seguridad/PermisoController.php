<?php

namespace App\Http\Controllers\Seguridad;

use App\Http\Controllers\Controller;
use App\Models\Permiso;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class PermisoController extends Controller
{
    public function __construct()
    {
        $this->middleware('can:permisos.ver')->only('index');
        $this->middleware('can:permisos.crear')->only('create', 'store');
        $this->middleware('can:permisos.editar')->only('edit', 'update');
        $this->middleware('can:permisos.eliminar')->only('destroy');
    }

    public function index(Request $request)
    {
        $q = trim((string) $request->query('q'));
        $modulo = (string) $request->query('modulo');

        $permisos = Permiso::query()
            ->withCount('roles')
            ->when($q !== '', fn ($query) => $query->where(function ($w) use ($q) {
                $w->where('nombre', 'like', "%{$q}%")
                  ->orWhere('codigo', 'like', "%{$q}%")
                  ->orWhere('descripcion', 'like', "%{$q}%");
            }))
            ->when($modulo !== '', fn ($query) => $query->where('modulo', $modulo))
            ->orderBy('modulo')
            ->orderBy('id')
            ->paginate(20)
            ->withQueryString();

        return view('seguridad.permisos.index', [
            'permisos' => $permisos,
            'q' => $q,
            'modulo' => $modulo,
            'modulos' => $this->modulos(),
        ]);
    }

    public function create()
    {
        return view('seguridad.permisos.form', [
            'permiso' => new Permiso(['estado' => 1]),
            'modulos' => $this->modulos(),
        ]);
    }

    public function store(Request $request)
    {
        $permiso = Permiso::create($this->validar($request));

        return redirect()->route('permisos.index')->with('ok', "Permiso {$permiso->codigo} creado.");
    }

    public function edit(Permiso $permiso)
    {
        return view('seguridad.permisos.form', [
            'permiso' => $permiso,
            'modulos' => $this->modulos(),
        ]);
    }

    public function update(Request $request, Permiso $permiso)
    {
        $permiso->update($this->validar($request, $permiso));

        return redirect()->route('permisos.index')->with('ok', "Permiso {$permiso->codigo} actualizado.");
    }

    public function destroy(Permiso $permiso)
    {
        DB::transaction(function () use ($permiso) {
            $permiso->roles()->detach();
            $permiso->delete();
        });

        return redirect()->route('permisos.index')->with('ok', "Permiso {$permiso->codigo} eliminado.");
    }

    private function validar(Request $request, ?Permiso $permiso = null): array
    {
        $request->merge(['codigo' => mb_strtolower(trim((string) $request->input('codigo')))]);

        $datos = $request->validate([
            'nombre' => ['required', 'string', 'max:100'],
            'codigo' => [
                'required', 'string', 'max:100',
                'regex:/^[a-z0-9_]+\.[a-z0-9_]+$/',
                Rule::unique('permisos', 'codigo')->ignore($permiso?->id),
            ],
            'modulo' => ['required', 'string', 'max:80'],
            'descripcion' => ['nullable', 'string', 'max:250'],
            'estado' => ['required', Rule::in([0, 1])],
        ], [
            'codigo.regex' => 'El código debe tener el formato modulo.accion, por ejemplo: celulas.ver',
        ], [
            'codigo' => 'código',
            'modulo' => 'módulo',
            'descripcion' => 'descripción',
        ]);

        $datos['estado'] = (int) $datos['estado'];

        return $datos;
    }

    private function modulos()
    {
        return Permiso::query()->distinct()->orderBy('modulo')->pluck('modulo');
    }
}
