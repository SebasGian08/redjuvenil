@extends('layouts.app')

@section('title', 'Tipos de contacto')

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
        <h4 class="fw-bold mb-0"><span class="text-muted fw-light">Configuración /</span> Tipos de contacto</h4>
        @can('tipos_contacto.crear')
            <a href="{{ route('tipos-contacto.create') }}" class="btn btn-primary">
                <i class="bx bx-plus me-1"></i> Nuevo tipo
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
                        <a href="{{ route('tipos-contacto.index') }}" class="btn btn-outline-secondary">Limpiar</a>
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
                        <th class="text-center">Seguimientos</th>
                        <th>Estado</th>
                        <th class="text-end">Acciones</th>
                    </tr>
                </thead>
                <tbody class="table-border-bottom-0">
                    @forelse ($tipos as $tipo)
                        <tr>
                            <td><strong>{{ $tipo->nombre }}</strong></td>
                            <td class="text-wrap">{{ $tipo->descripcion }}</td>
                            <td class="text-center">{{ $tipo->seguimientos_count }}</td>
                            <td>
                                @if ($tipo->estado)
                                    <span class="badge bg-label-success">Activo</span>
                                @else
                                    <span class="badge bg-label-secondary">Inactivo</span>
                                @endif
                            </td>
                            <td class="text-end">
                                @can('tipos_contacto.editar')
                                    <a href="{{ route('tipos-contacto.edit', $tipo) }}" class="btn btn-sm btn-icon btn-outline-primary" title="Editar">
                                        <i class="bx bx-edit-alt"></i>
                                    </a>
                                @endcan
                                @can('tipos_contacto.eliminar')
                                    <form action="{{ route('tipos-contacto.destroy', $tipo) }}" method="POST" class="d-inline"
                                          onsubmit="return confirm('¿Eliminar el tipo {{ $tipo->nombre }}?');">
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
                            <td colspan="5" class="text-center text-muted py-4">No hay tipos de contacto registrados.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($tipos->hasPages())
            <div class="card-footer">{{ $tipos->links() }}</div>
        @endif
    </div>
@endsection
