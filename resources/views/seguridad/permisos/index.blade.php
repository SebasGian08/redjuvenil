@extends('layouts.app')

@section('title', 'Permisos')

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
        <h4 class="fw-bold mb-0"><span class="text-muted fw-light">Seguridad /</span> Permisos</h4>
        @can('permisos.crear')
            <a href="{{ route('permisos.create') }}" class="btn btn-primary">
                <i class="bx bx-plus me-1"></i> Nuevo permiso
            </a>
        @endcan
    </div>

    <div class="card">
        <div class="card-header">
            <form method="GET" class="row g-2">
                <div class="col-md-5">
                    <div class="input-group input-group-merge">
                        <span class="input-group-text"><i class="bx bx-search"></i></span>
                        <input type="text" name="q" value="{{ $q }}" class="form-control" placeholder="Buscar por nombre o código">
                    </div>
                </div>
                <div class="col-md-3">
                    <select name="modulo" class="form-select" onchange="this.form.submit()">
                        <option value="">Todos los módulos</option>
                        @foreach ($modulos as $m)
                            <option value="{{ $m }}" @selected($modulo === $m)>{{ $m }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-auto">
                    <button class="btn btn-outline-primary">Buscar</button>
                    @if ($q !== '' || $modulo !== '')
                        <a href="{{ route('permisos.index') }}" class="btn btn-outline-secondary">Limpiar</a>
                    @endif
                </div>
            </form>
        </div>

        <div class="table-responsive text-nowrap">
            <table class="table table-hover">
                <thead>
                    <tr>
                        <th>Módulo</th>
                        <th>Nombre</th>
                        <th>Código</th>
                        <th class="text-center">Roles</th>
                        <th>Estado</th>
                        <th class="text-end">Acciones</th>
                    </tr>
                </thead>
                <tbody class="table-border-bottom-0">
                    @forelse ($permisos as $permiso)
                        <tr>
                            <td><span class="badge bg-label-info">{{ $permiso->modulo }}</span></td>
                            <td>{{ $permiso->nombre }}</td>
                            <td><code>{{ $permiso->codigo }}</code></td>
                            <td class="text-center">{{ $permiso->roles_count }}</td>
                            <td>
                                @if ($permiso->estado)
                                    <span class="badge bg-label-success">Activo</span>
                                @else
                                    <span class="badge bg-label-secondary">Inactivo</span>
                                @endif
                            </td>
                            <td class="text-end">
                                @can('permisos.editar')
                                    <a href="{{ route('permisos.edit', $permiso) }}" class="btn btn-sm btn-icon btn-outline-primary" title="Editar">
                                        <i class="bx bx-edit-alt"></i>
                                    </a>
                                @endcan
                                @can('permisos.eliminar')
                                    <form action="{{ route('permisos.destroy', $permiso) }}" method="POST" class="d-inline"
                                          onsubmit="return confirm('¿Eliminar el permiso {{ $permiso->codigo }}? Se quitará de {{ $permiso->roles_count }} rol(es).');">
                                        @csrf
                                        @method('DELETE')
                                        <button class="btn btn-sm btn-icon btn-outline-danger" title="Eliminar">
                                            <i class="bx bx-trash"></i>
                                        </button>
                                    </form>
                                @endcan
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center text-muted py-4">No se encontraron permisos.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($permisos->hasPages())
            <div class="card-footer">{{ $permisos->links() }}</div>
        @endif
    </div>
@endsection
