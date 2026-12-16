<?php

namespace App\Http\Controllers\Seguridad;

use App\Http\Controllers\Controller;
use App\Models\Permiso;
use App\Models\Rol;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class RolController extends Controller
{
    public function __construct()
    {
        $this->middleware('can:roles.ver')->only('index');
        $this->middleware('can:roles.crear')->only('create', 'store');
        $this->middleware('can:roles.editar')->only('edit', 'update');
        $this->middleware('can:roles.eliminar')->only('destroy');
    }

    public function index(Request $request)
    {
        $q = trim((string) $request->query('q'));

        $roles = Rol::query()
            ->withCount(['usuarios', 'permisos'])
            ->when($q !== '', fn ($query) => $query->where(function ($w) use ($q) {
                $w->where('nombre', 'like', "%{$q}%")->orWhere('descripcion', 'like', "%{$q}%");
            }))
            ->orderBy('nombre')
            ->paginate(15)
            ->withQueryString();

        return view('seguridad.roles.index', compact('roles', 'q'));
    }

    public function create()
    {
        return view('seguridad.roles.form', [
            'rol' => new Rol(['estado' => 1]),
            'permisosPorModulo' => $this->permisosPorModulo(),
            'asignados' => [],
        ]);
    }

    public function store(Request $request)
    {
        $datos = $this->validar($request);

        DB::transaction(function () use ($datos) {
            $rol = Rol::create($datos);
            $rol->permisos()->sync($datos['permisos'] ?? []);
        });

        return redirect()->route('roles.index')->with('ok', "Rol {$datos['nombre']} creado.");
    }

    public function edit(Rol $rol)
    {
        return view('seguridad.roles.form', [
            'rol' => $rol,
            'permisosPorModulo' => $this->permisosPorModulo(),
            'asignados' => $rol->permisos()->pluck('permisos.id')->all(),
        ]);
    }

    public function update(Request $request, Rol $rol)
    {
        $datos = $this->validar($request, $rol);

        // El rol ADMINISTRADOR no se renombra ni se desactiva.
        if ($rol->esAdministrador()) {
            $datos['nombre'] = Rol::ADMINISTRADOR;
            $datos['estado'] = 1;
        }

        DB::transaction(function () use ($rol, $datos) {
            $rol->update($datos);
            $rol->permisos()->sync($datos['permisos'] ?? []);
        });

        return redirect()->route('roles.index')->with('ok', "Rol {$rol->nombre} actualizado.");
    }

    public function destroy(Rol $rol)
    {
        if ($rol->esAdministrador()) {
            return back()->with('error', 'El rol ADMINISTRADOR no se puede eliminar.');
        }

        if ($rol->usuarios()->exists()) {
            return back()->with('error', "El rol {$rol->nombre} tiene usuarios asignados. Quítaselo a esos usuarios o desactiva el rol.");
        }

        DB::transaction(function () use ($rol) {
            $rol->permisos()->detach();
            $rol->delete();
        });

        return redirect()->route('roles.index')->with('ok', "Rol {$rol->nombre} eliminado.");
    }

    private function validar(Request $request, ?Rol $rol = null): array
    {
        $request->merge(['nombre' => mb_strtoupper(trim((string) $request->input('nombre')))]);

        $datos = $request->validate([
            'nombre' => ['required', 'string', 'max:80', Rule::unique('roles', 'nombre')->ignore($rol?->id)],
            'descripcion' => ['nullable', 'string', 'max:250'],
            'estado' => ['required', Rule::in([0, 1])],
            'permisos' => ['nullable', 'array'],
            'permisos.*' => ['integer', 'exists:permisos,id'],
        ], [], [
            'nombre' => 'nombre',
            'descripcion' => 'descripción',
        ]);

        $datos['estado'] = (int) $datos['estado'];

        return $datos;
    }

    private function permisosPorModulo()
    {
        return Permiso::orderBy('modulo')->orderBy('id')->get()->groupBy('modulo');
    }
}
