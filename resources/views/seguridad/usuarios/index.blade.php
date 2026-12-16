@extends('layouts.app')

@section('title', 'Usuarios')

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
        <h4 class="fw-bold mb-0"><span class="text-muted fw-light">Seguridad /</span> Usuarios</h4>
        @can('usuarios.crear')
            <a href="{{ route('usuarios.create') }}" class="btn btn-primary">
                <i class="bx bx-plus me-1"></i> Nuevo usuario
            </a>
        @endcan
    </div>

    <div class="card">
        <div class="card-header">
            <form method="GET" class="row g-2">
                <div class="col-md-4">
                    <div class="input-group input-group-merge">
                        <span class="input-group-text"><i class="bx bx-search"></i></span>
                        <input type="text" name="q" value="{{ $q }}" class="form-control" placeholder="Usuario, correo o nombre">
                    </div>
                </div>
                <div class="col-md-3">
                    <select name="rol" class="form-select" onchange="this.form.submit()">
                        <option value="">Todos los roles</option>
                        @foreach ($roles as $rol)
                            <option value="{{ $rol->id }}" @selected($rolId == $rol->id)>{{ $rol->nombre }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2">
                    <select name="estado" class="form-select" onchange="this.form.submit()">
                        <option value="">Todos</option>
                        <option value="1" @selected($estado === '1')>Activos</option>
                        <option value="0" @selected($estado === '0')>Inactivos</option>
                    </select>
                </div>
                <div class="col-auto">
                    <button class="btn btn-outline-primary">Buscar</button>
                    @if ($q !== '' || $rolId || ($estado ?? '') !== '')
                        <a href="{{ route('usuarios.index') }}" class="btn btn-outline-secondary">Limpiar</a>
                    @endif
                </div>
            </form>
        </div>

        <div class="table-responsive text-nowrap">
            <table class="table table-hover">
                <thead>
                    <tr>
                        <th>Usuario</th>
                        <th>Persona</th>
                        <th>Roles</th>
                        <th>Último acceso</th>
                        <th>Estado</th>
                        <th class="text-end">Acciones</th>
                    </tr>
                </thead>
                <tbody class="table-border-bottom-0">
                    @forelse ($usuarios as $u)
                        <tr>
                            <td>
                                <div class="d-flex align-items-center">
                                    <div class="avatar avatar-sm me-2">
                                        <span class="avatar-initial rounded-circle bg-label-primary">{{ mb_strtoupper(mb_substr($u->username, 0, 1)) }}</span>
                                    </div>
                                    <div>
                                        <strong>{{ $u->username }}</strong>
                                        @if ($u->id === auth()->id())
                                            <span class="badge bg-label-info ms-1">Tú</span>
                                        @endif
                                        <small class="d-block text-muted">{{ $u->email ?: 'Sin correo' }}</small>
                                    </div>
                                </div>
                            </td>
                            <td>{{ $u->persona?->nombre_completo ?? '—' }}</td>
                            <td>
                                @foreach ($u->roles as $rol)
                                    <span class="badge bg-label-{{ $rol->esAdministrador() ? 'primary' : 'secondary' }}">{{ $rol->nombre }}</span>
                                @endforeach
                            </td>
                            <td>{{ $u->ultimo_acceso?->format('d/m/Y H:i') ?? 'Nunca' }}</td>
                            <td>
                                @if ($u->estado)
                                    <span class="badge bg-label-success">Activo</span>
                                @else
                                    <span class="badge bg-label-secondary">Inactivo</span>
                                @endif
                            </td>
                            <td class="text-end">
                                @can('usuarios.editar')
                                    <a href="{{ route('usuarios.edit', $u) }}" class="btn btn-sm btn-icon btn-outline-primary" title="Editar">
                                        <i class="bx bx-edit-alt"></i>
                                    </a>
                                    @if ($u->id !== auth()->id())
                                        <form action="{{ route('usuarios.estado', $u) }}" method="POST" class="d-inline">
                                            @csrf
                                            @method('PATCH')
                                            <button class="btn btn-sm btn-icon btn-outline-{{ $u->estado ? 'warning' : 'success' }}"
                                                    title="{{ $u->estado ? 'Desactivar' : 'Activar' }}">
                                                <i class="bx {{ $u->estado ? 'bx-block' : 'bx-check' }}"></i>
                                            </button>
                                        </form>
                                    @endif
                                @endcan
                                @can('usuarios.eliminar')
                                    @if ($u->id !== auth()->id())
                                        <form action="{{ route('usuarios.destroy', $u) }}" method="POST" class="d-inline"
                                              onsubmit="return confirm('¿Eliminar el usuario {{ $u->username }}? Esta acción no se puede deshacer.');">
                                            @csrf
                                            @method('DELETE')
                                            <button class="btn btn-sm btn-icon btn-outline-danger" title="Eliminar">
                                                <i class="bx bx-trash"></i>
                                            </button>
                                        </form>
                                    @endif
                                @endcan
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center text-muted py-4">No se encontraron usuarios.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($usuarios->hasPages())
            <div class="card-footer">{{ $usuarios->links() }}</div>
        @endif
    </div>
@endsection
