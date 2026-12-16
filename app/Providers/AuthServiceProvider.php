<?php

namespace App\Providers;

use App\Models\Usuario;
use Illuminate\Foundation\Support\Providers\AuthServiceProvider as ServiceProvider;
use Illuminate\Support\Facades\Gate;

class AuthServiceProvider extends ServiceProvider
{
    /**
     * The model to policy mappings for the application.
     *
     * @var array<class-string, class-string>
     */
    protected $policies = [
        //
    ];

    /**
     * Control de acceso por permisos de la tabla "permisos".
     *
     * Uso: middleware('can:usuarios.ver'), @can('usuarios.crear'), Gate::allows('roles.editar')
     * El rol ADMINISTRADOR tiene acceso a todo.
     */
    public function boot(): void
    {
        $this->registerPolicies();

        Gate::before(function (Usuario $usuario, string $permiso) {
            if ($usuario->esAdministrador()) {
                return true;
            }

            return $usuario->tienePermiso($permiso) ? true : null;
        });
    }
}
