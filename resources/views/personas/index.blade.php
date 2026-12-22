@extends('layouts.app')

@section('title', 'Personas')

@push('styles')
<style>
    .tabla-personas { font-size: .875rem; }
    .tabla-personas > :not(caption) > * > * { padding: .55rem .6rem; vertical-align: middle; }
    .tabla-personas > :not(caption) > * > *:first-child { padding-left: 1.25rem; }
    .tabla-personas thead th { font-size: .72rem; letter-spacing: .03em; white-space: nowrap; }
    .tabla-personas td strong { line-height: 1.25; }
    .tabla-personas .badge-celula { white-space: normal; text-align: left; line-height: 1.25; }
    .tabla-personas .badge { font-size: .72rem; }
    /* Edición rápida */
    .celda-editable { cursor: pointer; }
    .celda-editable:hover, .celda-editable:focus-visible { box-shadow: inset 0 0 0 1px #696cff; border-radius: .25rem; outline: 0; }
    .celda-editable.editando { box-shadow: none; min-width: 8.5rem; }
    .celda-editable.guardando { opacity: .45; pointer-events: none; }
    .aviso-rapido { position: fixed; right: 1.5rem; bottom: 1.5rem; z-index: 1100; max-width: 22rem; padding: .65rem 1rem; border-radius: .375rem; color: #fff; opacity: 0; visibility: hidden; transition: opacity .2s; }
    .aviso-rapido.visible { opacity: 1; visibility: visible; }
</style>
@endpush

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
        <h4 class="fw-bold mb-0"><span class="text-muted fw-light">Congregación /</span> Personas</h4>
        <div class="d-flex flex-wrap gap-2">
            <button type="button" class="btn btn-outline-success" data-bs-toggle="modal" data-bs-target="#modalExportar">
                <i class="bx bx-download me-1"></i> Exportar Excel
            </button>
            @can('personas.crear')
                <button type="button" class="btn btn-outline-success" data-bs-toggle="modal" data-bs-target="#modalImportar">
                    <i class="bx bx-spreadsheet me-1"></i> Importar Excel
                </button>
                <a href="{{ route('personas.create') }}" class="btn btn-primary">
                    <i class="bx bx-plus me-1"></i> Nueva persona
                </a>
            @endcan
        </div>
    </div>

    <div class="card">
        <div class="card-header">
            <form method="GET" class="row g-2">
                <div class="col-md-3">
                    <div class="input-group input-group-merge">
                        <span class="input-group-text"><i class="bx bx-search"></i></span>
                        <input type="text" name="q" value="{{ $q }}" class="form-control" placeholder="Nombre, celular o correo">
                    </div>
                </div>
                <div class="col-md-2">
                    <select name="tipo" class="form-select" onchange="this.form.submit()">
                        <option value="">Todos los tipos</option>
                        @foreach ($tipos as $tipo)
                            <option value="{{ $tipo->id }}" @selected($tipoId == $tipo->id)>{{ $tipo->nombre }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2">
                    <select name="ministerio" class="form-select" onchange="this.form.submit()">
                        <option value="">Todos los ministerios</option>
                        @foreach ($ministerios as $m)
                            <option value="{{ $m->id }}" @selected($ministerioId === (string) $m->id)>{{ $m->nombre }}</option>
                        @endforeach
                        <option value="sin" @selected($ministerioId === 'sin')>Sin ministerio</option>
                    </select>
                </div>
                <div class="col-md-2">
                    <select name="sexo" class="form-select" onchange="this.form.submit()">
                        <option value="">Sexo: todos</option>
                        <option value="M" @selected($sexo === 'M')>Masculino</option>
                        <option value="F" @selected($sexo === 'F')>Femenino</option>
                        <option value="OTRO" @selected($sexo === 'OTRO')>Otro</option>
                    </select>
                </div>
                <div class="col-md-1">
                    <select name="estado" class="form-select" onchange="this.form.submit()">
                        <option value="">Estado</option>
                        <option value="1" @selected($estado === '1')>Activos</option>
                        <option value="0" @selected($estado === '0')>Inactivos</option>
                    </select>
                </div>
                <div class="col-auto">
                    <button class="btn btn-outline-primary">Buscar</button>
                    @if ($q !== '' || $tipoId || $ministerioId !== '' || $sexo !== '' || ($estado ?? '') !== '')
                        <a href="{{ route('personas.index') }}" class="btn btn-outline-secondary">Limpiar</a>
                    @endif
                </div>
            </form>
        </div>

        {{-- Tabla compacta: el texto largo baja de línea para que entren todas las columnas sin scroll horizontal --}}
        <div class="table-responsive">
            <table class="table table-hover tabla-personas">
                <thead>
                    <tr>
                        <th>Nombre</th>
                        <th>Tipo</th>
                        <th>Ministerio</th>
                        <th>Célula</th>
                        <th class="text-center">Edad</th>
                        <th>Celular</th>
                        <th>Bautizado</th>
                        <th>Estado</th>
                        <th class="text-end"><span class="visually-hidden">Acciones</span></th>
                    </tr>
                </thead>
                <tbody class="table-border-bottom-0">
                    @php($editable = auth()->user()->can('personas.editar') ? 'celda-editable' : '')
                    @forelse ($personas as $p)
                        <tr data-url-rapida="{{ route('personas.rapido', $p) }}">
                            <td>
                                <div class="d-flex align-items-center">
                                    <div class="avatar avatar-sm me-2">
                                        <span class="avatar-initial rounded-circle bg-label-{{ $p->sexo === 'F' ? 'danger' : 'primary' }}">
                                            {{ mb_strtoupper(mb_substr($p->nombres, 0, 1) . mb_substr($p->apellido_paterno ?? '', 0, 1)) }}
                                        </span>
                                    </div>
                                    <div>
                                        <strong>{{ $p->nombre_completo }}</strong>
                                        @if ($p->usuario)
                                            <span class="badge bg-label-info ms-1" title="Tiene usuario del sistema"><i class="bx bx-user-check"></i> {{ $p->usuario->username }}</span>
                                        @endif
                                        <small class="d-block text-muted">{{ $p->email ?: '' }}</small>
                                    </div>
                                </div>
                            </td>
                            <td class="{{ $editable }}" @if ($editable) tabindex="0" role="button" title="Clic para editar" data-campo="tipo_persona_id" data-titulo="Tipo de persona" data-valor="{{ $p->tipo_persona_id }}" @endif>
                                @include('personas.partials.celda', ['campo' => 'tipo_persona_id'])
                            </td>
                            <td>
                                @forelse ($p->ministeriosActivos as $m)
                                    <span class="badge bg-label-primary">{{ $m->nombre }}</span>
                                @empty
                                    <span class="text-muted">—</span>
                                @endforelse
                            </td>
                            <td>
                                @php($enCelulas = $p->cargosCelula->toBase()->map(fn ($r) => [$r->celula, $r->puesto])
                                    ->merge($p->celulasActuales->toBase()->reject(fn ($i) => $p->cargosCelula->contains('celula_id', $i->celula_id))->map(fn ($i) => [$i->celula, 'Integrante'])))
                                @forelse ($enCelulas as [$cel, $puesto])
                                    <div class="small mb-1">
                                        @can('celulas.ver')
                                            <a href="{{ route('celulas.show', $cel) }}" class="badge bg-label-info badge-celula" title="{{ $cel->codigo }}">{{ $cel->nombre }}</a>
                                        @else
                                            <span class="badge bg-label-info badge-celula" title="{{ $cel->codigo }}">{{ $cel->nombre }}</span>
                                        @endcan
                                        <span class="text-muted">{{ $puesto }}</span>
                                    </div>
                                @empty
                                    <span class="badge bg-label-warning">Sin célula</span>
                                @endforelse
                            </td>
                            <td class="text-center {{ $editable }}" @if ($editable) tabindex="0" role="button" title="Clic para editar" data-campo="fecha_nacimiento" data-titulo="Fecha de nacimiento" data-valor="{{ $p->fecha_nacimiento?->format('Y-m-d') }}" @endif>
                                @include('personas.partials.celda', ['campo' => 'fecha_nacimiento'])
                            </td>
                            <td class="text-nowrap {{ $editable }}" @if ($editable) tabindex="0" role="button" title="Clic para editar" data-campo="celular" data-titulo="Celular" data-valor="{{ $p->celular }}" @endif>
                                @include('personas.partials.celda', ['campo' => 'celular'])
                            </td>
                            <td class="{{ $editable }}" @if ($editable) tabindex="0" role="button" title="Clic para editar" data-campo="bautizado" data-titulo="Bautizado" data-valor="{{ (int) $p->bautizado }}" data-fecha-bautismo="{{ $p->fecha_bautismo?->format('d/m/Y') }}" @endif>
                                @include('personas.partials.celda', ['campo' => 'bautizado'])
                            </td>
                            <td class="{{ $editable }}" @if ($editable) tabindex="0" role="button" title="Clic para editar" data-campo="estado" data-titulo="Estado" data-valor="{{ (int) $p->estado }}" @endif>
                                @include('personas.partials.celda', ['campo' => 'estado'])
                            </td>
                            <td class="text-end text-nowrap">
                                @can('personas.editar')
                                    <a href="{{ route('personas.edit', $p) }}" class="btn btn-sm btn-icon btn-outline-primary" title="Editar">
                                        <i class="bx bx-edit-alt"></i>
                                    </a>
                                @endcan
                                @can('personas.eliminar')
                                    <form action="{{ route('personas.destroy', $p) }}" method="POST" class="d-inline"
                                          onsubmit="return confirm('¿Eliminar a {{ addslashes($p->nombre_completo) }}?');">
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
                            <td colspan="9" class="text-center text-muted py-4">No se encontraron personas.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="card-footer d-flex flex-wrap justify-content-between align-items-center gap-2">
            <small class="text-muted">{{ $personas->total() }} persona(s)@if ($editable) · Haz clic en tipo, edad, celular, bautizado o estado para editarlos @endif</small>
            @if ($personas->hasPages())
                {{ $personas->links() }}
            @endif
        </div>
    </div>
@endsection

@push('scripts')
    @include('personas.partials.modal-exportar')
@endpush

@can('personas.editar')
    @push('scripts')
        @include('personas.partials.edicion-rapida')
    @endpush
@endcan

@can('personas.crear')
    @push('scripts')
        @include('personas.partials.modal-importar')
    @endpush
@endcan
