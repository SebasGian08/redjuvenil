<?php

namespace App\Http\Controllers\Seguridad;

use App\Http\Controllers\Controller;
use App\Models\Persona;
use App\Models\Rol;
use App\Models\Usuario;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class UsuarioController extends Controller
{
    public function __construct()
    {
        $this->middleware('can:usuarios.ver')->only('index');
        $this->middleware('can:usuarios.crear')->only('create', 'store');
        $this->middleware('can:usuarios.editar')->only('edit', 'update', 'cambiarEstado');
        $this->middleware('can:usuarios.eliminar')->only('destroy');
    }

    public function index(Request $request)
    {
        $q = trim((string) $request->query('q'));
        $rolId = $request->query('rol');
        $estado = $request->query('estado');

        $usuarios = Usuario::query()
            ->with(['roles', 'persona'])
            ->when($q !== '', fn ($query) => $query->where(function ($w) use ($q) {
                $w->where('username', 'like', "%{$q}%")
                  ->orWhere('email', 'like', "%{$q}%")
                  ->orWhereHas('persona', fn ($p) => $p->where(DB::raw("CONCAT_WS(' ', nombres, apellido_paterno, apellido_materno)"), 'like', "%{$q}%"));
            }))
            ->when($rolId, fn ($query) => $query->whereHas('roles', fn ($r) => $r->where('roles.id', $rolId)))
            ->when($estado !== null && $estado !== '', fn ($query) => $query->where('estado', (int) $estado))
            ->orderBy('username')
            ->paginate(15)
            ->withQueryString();

        return view('seguridad.usuarios.index', [
            'usuarios' => $usuarios,
            'q' => $q,
            'rolId' => $rolId,
            'estado' => $estado,
            'roles' => Rol::orderBy('nombre')->get(),
        ]);
    }

    public function create()
    {
        return view('seguridad.usuarios.form', $this->datosFormulario(new Usuario(['estado' => 1])));
    }

    public function store(Request $request)
    {
        $datos = $this->validar($request);

        DB::transaction(function () use ($datos) {
            $usuario = Usuario::create($datos);
            $usuario->roles()->sync($datos['roles']);
        });

        return redirect()->route('usuarios.index')->with('ok', "Usuario {$datos['username']} creado.");
    }

    public function edit(Usuario $usuario)
    {
        return view('seguridad.usuarios.form', $this->datosFormulario($usuario));
    }

    public function update(Request $request, Usuario $usuario)
    {
        $datos = $this->validar($request, $usuario);

        if ($error = $this->validarCambioPropioOAdmin($usuario, (int) $datos['estado'], $datos['roles'])) {
            return back()->withInput()->with('error', $error);
        }

        if (empty($datos['password'])) {
            unset($datos['password']);
        }

        DB::transaction(function () use ($usuario, $datos) {
            $usuario->update($datos);
            $usuario->roles()->sync($datos['roles']);
        });

        return redirect()->route('usuarios.index')->with('ok', "Usuario {$usuario->username} actualizado.");
    }

    public function cambiarEstado(Usuario $usuario)
    {
        $nuevo = $usuario->estado ? 0 : 1;

        if ($error = $this->validarCambioPropioOAdmin($usuario, $nuevo, $usuario->roles->pluck('id')->all())) {
            return back()->with('error', $error);
        }

        $usuario->update(['estado' => $nuevo]);

        return back()->with('ok', "Usuario {$usuario->username} " . ($nuevo ? 'activado.' : 'desactivado.'));
    }

    public function destroy(Usuario $usuario)
    {
        if ($usuario->id === Auth::id()) {
            return back()->with('error', 'No puedes eliminar tu propio usuario.');
        }

        if ($this->esUltimoAdministrador($usuario)) {
            return back()->with('error', 'No se puede eliminar al último administrador activo.');
        }

        // Si el usuario ya registró movimientos, se conserva para no perder el historial.
        $tieneHistorial = DB::table('celula_historial')->where('usuario_registro_id', $usuario->id)->exists()
            || DB::table('celula_responsables_historial')->where('usuario_registro_id', $usuario->id)->exists();

        if ($tieneHistorial) {
            return back()->with('error', "El usuario {$usuario->username} tiene movimientos registrados. Desactívalo en lugar de eliminarlo.");
        }

        DB::transaction(function () use ($usuario) {
            $usuario->roles()->detach();
            $usuario->delete();
        });

        return redirect()->route('usuarios.index')->with('ok', "Usuario {$usuario->username} eliminado.");
    }

    private function validar(Request $request, ?Usuario $usuario = null): array
    {
        $request->merge([
            'username' => mb_strtolower(trim((string) $request->input('username'))),
            'email' => trim((string) $request->input('email')) ?: null,
        ]);

        $datos = $request->validate([
            'username' => ['required', 'string', 'min:3', 'max:60', 'alpha_dash', Rule::unique('usuarios', 'username')->ignore($usuario?->id)],
            'email' => ['nullable', 'email', 'max:150', Rule::unique('usuarios', 'email')->ignore($usuario?->id)],
            'password' => [$usuario ? 'nullable' : 'required', 'confirmed', Password::min(8)->letters()->numbers()],
            'persona_id' => ['nullable', 'integer', 'exists:personas,id', Rule::unique('usuarios', 'persona_id')->ignore($usuario?->id)],
            'estado' => ['required', Rule::in([0, 1])],
            'roles' => ['required', 'array', 'min:1'],
            'roles.*' => ['integer', 'exists:roles,id'],
        ], [
            'roles.required' => 'Asigna al menos un rol.',
            'persona_id.unique' => 'Esa persona ya tiene un usuario.',
        ], [
            'username' => 'usuario',
            'email' => 'correo',
            'password' => 'contraseña',
            'persona_id' => 'persona',
        ]);

        $datos['estado'] = (int) $datos['estado'];

        return $datos;
    }

    /** Evita quedarse sin acceso: no desactivarse a uno mismo ni dejar el sistema sin administradores. */
    private function validarCambioPropioOAdmin(Usuario $usuario, int $nuevoEstado, array $nuevosRoles): ?string
    {
        $adminId = Rol::where('nombre', Rol::ADMINISTRADOR)->value('id');
        $sigueSiendoAdmin = in_array($adminId, array_map('intval', $nuevosRoles), true);

        if ($usuario->id === Auth::id()) {
            if ($nuevoEstado !== 1) {
                return 'No puedes desactivar tu propio usuario.';
            }
            if ($usuario->esAdministrador() && ! $sigueSiendoAdmin) {
                return 'No puedes quitarte a ti mismo el rol ADMINISTRADOR.';
            }
        }

        if ($this->esUltimoAdministrador($usuario) && ($nuevoEstado !== 1 || ! $sigueSiendoAdmin)) {
            return 'Debe quedar al menos un administrador activo en el sistema.';
        }

        return null;
    }

    private function esUltimoAdministrador(Usuario $usuario): bool
    {
        if (! $usuario->esAdministrador() || ! $usuario->estado) {
            return false;
        }

        return ! Usuario::query()
            ->where('id', '!=', $usuario->id)
            ->where('estado', 1)
            ->whereHas('roles', fn ($r) => $r->where('nombre', Rol::ADMINISTRADOR))
            ->exists();
    }

    private function datosFormulario(Usuario $usuario): array
    {
        // Personas activas sin usuario (más la que ya tiene este usuario).
        $personas = Persona::query()
            ->where('estado', 1)
            ->where(function ($q) use ($usuario) {
                $q->whereDoesntHave('usuario');
                if ($usuario->persona_id) {
                    $q->orWhere('id', $usuario->persona_id);
                }
            })
            ->orderBy('nombres')
            ->orderBy('apellido_paterno')
            ->get();

        return [
            'usuario' => $usuario,
            'roles' => Rol::orderBy('nombre')->get(),
            'personas' => $personas,
            'asignados' => $usuario->exists ? $usuario->roles->pluck('id')->all() : [],
        ];
    }
}
