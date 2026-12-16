@extends('layouts.app')

@section('title', 'Ministerios')

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
        <h4 class="fw-bold mb-0"><span class="text-muted fw-light">Configuración /</span> Ministerios</h4>
        @can('ministerios.crear')
            <a href="{{ route('ministerios.create') }}" class="btn btn-primary">
                <i class="bx bx-plus me-1"></i> Nuevo ministerio
            </a>
        @endcan
    </div>

    <div class="card">
        <div class="card-header">
            <form method="GET" class="row g-2">
                <div class="col-md-6">
                    <div class="input-group input-group-merge">
                        <span class="input-group-text"><i class="bx bx-search"></i></span>
                        <input type="text" name="q" value="{{ $q }}" class="form-control" placeholder="Buscar por código, nombre o descripción">
                    </div>
                </div>
                <div class="col-auto">
                    <button class="btn btn-outline-primary">Buscar</button>
                    @if ($q !== '')
                        <a href="{{ route('ministerios.index') }}" class="btn btn-outline-secondary">Limpiar</a>
                    @endif
                </div>
            </form>
        </div>

        <div class="table-responsive text-nowrap">
            <table class="table table-hover">
                <thead>
                    <tr>
                        <th>Código</th>
                        <th>Nombre</th>
                        <th>Descripción</th>
                        <th class="text-center">Células</th>
                        <th class="text-center">Personas</th>
                        <th>Estado</th>
                        <th class="text-end">Acciones</th>
                    </tr>
                </thead>
                <tbody class="table-border-bottom-0">
                    @forelse ($ministerios as $ministerio)
                        <tr>
                            <td><span class="badge bg-label-primary">{{ $ministerio->codigo }}</span></td>
                            <td><strong>{{ $ministerio->nombre }}</strong></td>
                            <td class="text-wrap">{{ $ministerio->descripcion }}</td>
                            <td class="text-center">{{ $ministerio->celulas_count }}</td>
                            <td class="text-center">{{ $ministerio->personas_count }}</td>
                            <td>
                                @if ($ministerio->estado)
                                    <span class="badge bg-label-success">Activo</span>
                                @else
                                    <span class="badge bg-label-secondary">Inactivo</span>
                                @endif
                            </td>
                            <td class="text-end">
                                @can('ministerios.editar')
                                    <a href="{{ route('ministerios.edit', $ministerio) }}" class="btn btn-sm btn-icon btn-outline-primary" title="Editar">
                                        <i class="bx bx-edit-alt"></i>
                                    </a>
                                @endcan
                                @can('ministerios.eliminar')
                                    <form action="{{ route('ministerios.destroy', $ministerio) }}" method="POST" class="d-inline"
                                          onsubmit="return confirm('¿Eliminar el ministerio {{ addslashes($ministerio->nombre) }}?');">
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
                            <td colspan="7" class="text-center text-muted py-4">No hay ministerios registrados.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($ministerios->hasPages())
            <div class="card-footer">{{ $ministerios->links() }}</div>
        @endif
    </div>
@endsection
