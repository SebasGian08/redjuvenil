@extends('layouts.app')

@section('title', 'Roles')

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
        <h4 class="fw-bold mb-0"><span class="text-muted fw-light">Seguridad /</span> Roles</h4>
        @can('roles.crear')
            <a href="{{ route('roles.create') }}" class="btn btn-primary">
                <i class="bx bx-plus me-1"></i> Nuevo rol
            </a>
        @endcan
    </div>

    <div class="card">
        <div class="card-header">
            <form method="GET" class="row g-2">
                <div class="col-md-6">
                    <div class="input-group input-group-merge">
                        <span class="input-group-text"><i class="bx bx-search"></i></span>
                        <input type="text" name="q" value="{{ $q }}" class="form-control" placeholder="Buscar por nombre o descripción">
                    </div>
                </div>
                <div class="col-auto">
                    <button class="btn btn-outline-primary">Buscar</button>
                    @if ($q !== '')
                        <a href="{{ route('roles.index') }}" class="btn btn-outline-secondary">Limpiar</a>
                    @endif
                </div>
            </form>
        </div>

        <div class="table-responsive text-nowrap">
            <table class="table table-hover">
                <thead>
                    <tr>
                        <th>Nombre</th>
                        <th>Descripción</th>
                        <th class="text-center">Usuarios</th>
                        <th class="text-center">Permisos</th>
                        <th>Estado</th>
                        <th class="text-end">Acciones</th>
                    </tr>
                </thead>
                <tbody class="table-border-bottom-0">
                    @forelse ($roles as $rol)
                        <tr>
                            <td><strong>{{ $rol->nombre }}</strong></td>
                            <td class="text-wrap">{{ $rol->descripcion }}</td>
                            <td class="text-center">{{ $rol->usuarios_count }}</td>
                            <td class="text-center">
                                @if ($rol->esAdministrador())
                                    <span class="badge bg-label-primary">Todos</span>
                                @else
                                    {{ $rol->permisos_count }}
                                @endif
                            </td>
                            <td>
                                @if ($rol->estado)
                                    <span class="badge bg-label-success">Activo</span>
                                @else
                                    <span class="badge bg-label-secondary">Inactivo</span>
                                @endif
                            </td>
                            <td class="text-end">
                                @can('roles.editar')
                                    <a href="{{ route('roles.edit', $rol) }}" class="btn btn-sm btn-icon btn-outline-primary" title="Editar">
                                        <i class="bx bx-edit-alt"></i>
                                    </a>
                                @endcan
                                @can('roles.eliminar')
                                    @unless ($rol->esAdministrador())
                                        <form action="{{ route('roles.destroy', $rol) }}" method="POST" class="d-inline"
                                              onsubmit="return confirm('¿Eliminar el rol {{ $rol->nombre }}?');">
                                            @csrf
                                            @method('DELETE')
                                            <button class="btn btn-sm btn-icon btn-outline-danger" title="Eliminar">
                                                <i class="bx bx-trash"></i>
                                            </button>
                                        </form>
                                    @endunless
                                @endcan
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center text-muted py-4">No hay roles registrados.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($roles->hasPages())
            <div class="card-footer">{{ $roles->links() }}</div>
        @endif
    </div>
@endsection
