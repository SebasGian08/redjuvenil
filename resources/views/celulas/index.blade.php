@extends('layouts.app')

@section('title', 'Células')

@php($hayFiltros = $q !== '' || $ministerioId || ($estado ?? '') !== '' || $integrantes !== '')

@push('styles')
<style>
    .celula-card { transition: transform .15s ease, box-shadow .15s ease; }
    .celula-card:hover { transform: translateY(-3px); box-shadow: 0 .5rem 1.25rem rgba(105, 108, 255, .18); }
    .celula-card .franja { height: 4px; border-radius: .5rem .5rem 0 0; }
    .celula-card .avatar-group .avatar { margin-left: -.55rem; border: 2px solid #fff; border-radius: 50%; }
    .celula-card .avatar-group .avatar:first-child { margin-left: 0; }
    .celula-card .resp-label { font-size: .7rem; letter-spacing: .03em; }
    /* Tabla tipo hoja: Rol | Nombre */
    .gc-tabla { width: 100%; border-collapse: collapse; font-size: .82rem; }
    .gc-tabla th, .gc-tabla td { border: 1px solid #d9dee3; padding: .2rem .5rem; vertical-align: middle; }
    .gc-tabla thead th { background: #fff; text-align: center; font-weight: 700; color: #384551; font-size: .9rem; }
    .gc-tabla td.rol { width: 34%; font-weight: 700; color: #384551; white-space: nowrap; }
    .gc-tabla td.nombre { color: #384551; }
    .gc-tabla tr.r-supervisor td { background: #fbe2d5; }
    .gc-tabla tr.r-tutor td { background: #dde8f5; }
    .gc-tabla tr.r-timoteo td { background: #e2efda; }
    .gc-tabla tr.r-servidor td { background: #fdefd8; }
    .gc-tabla tr.r-asistente td { background: #b4c6e7; }
    .gc-tabla tr.r-asistente-f td { background: #f4d7ef; }
    .gc-tabla td.vacio { color: #a1acb8; font-style: italic; }
    .grupo-ministerio { border-left: 3px solid var(--bs-primary, #696cff); padding-left: .75rem; }
</style>
@endpush

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
        <h4 class="fw-bold mb-0"><span class="text-muted fw-light">Congregación /</span> Células</h4>
        <div class="d-flex gap-2">
            {{-- Selector de vista --}}
            <div class="btn-group" role="group" aria-label="Vista">
                <a href="{{ request()->fullUrlWithQuery(['vista' => 'lista', 'page' => null]) }}"
                   class="btn btn-outline-secondary {{ $vista === 'lista' ? 'active' : '' }}" title="Ver como lista">
                    <i class="bx bx-list-ul"></i><span class="d-none d-sm-inline ms-1">Lista</span>
                </a>
                <a href="{{ request()->fullUrlWithQuery(['vista' => 'tarjetas', 'page' => null]) }}"
                   class="btn btn-outline-secondary {{ $vista === 'tarjetas' ? 'active' : '' }}" title="Ver como tarjetas">
                    <i class="bx bx-grid-alt"></i><span class="d-none d-sm-inline ms-1">Tarjetas</span>
                </a>
            </div>
            @can('celulas.crear')
                <a href="{{ route('celulas.create') }}" class="btn btn-primary">
                    <i class="bx bx-plus me-1"></i> Nueva célula
                </a>
            @endcan
        </div>
    </div>

    {{-- Filtros --}}
    <div class="card mb-4">
        <div class="card-body py-3">
            <form method="GET" class="row g-2">
                <div class="col-md-3">
                    <div class="input-group input-group-merge">
                        <span class="input-group-text"><i class="bx bx-search"></i></span>
                        <input type="text" name="q" value="{{ $q }}" class="form-control" placeholder="Código o nombre">
                    </div>
                </div>
                <div class="col-md-3">
                    <select name="ministerio" class="form-select" onchange="this.form.submit()">
                        <option value="">Todos los ministerios</option>
                        @foreach ($ministerios as $m)
                            <option value="{{ $m->id }}" @selected($ministerioId == $m->id)>{{ $m->nombre }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2">
                    <select name="integrantes" class="form-select" onchange="this.form.submit()">
                        <option value="">Integrantes: todas</option>
                        <option value="con" @selected($integrantes === 'con')>Con integrantes</option>
                        <option value="sin" @selected($integrantes === 'sin')>Sin integrantes</option>
                    </select>
                </div>
                <div class="col-md-2">
                    <select name="estado" class="form-select" onchange="this.form.submit()">
                        <option value="">Estado: todos</option>
                        <option value="1" @selected($estado === '1')>Activas</option>
                        <option value="0" @selected($estado === '0')>Inactivas</option>
                    </select>
                </div>
                <div class="col-auto">
                    <button class="btn btn-outline-primary">Buscar</button>
                    @if ($hayFiltros)
                        <a href="{{ route('celulas.index') }}" class="btn btn-outline-secondary">Limpiar</a>
                    @endif
                </div>
            </form>
        </div>
    </div>

    @if ($vista === 'tarjetas')
        {{-- ===================== VISTA TARJETAS ===================== --}}
        @forelse ($celulas->groupBy(fn ($c) => $c->ministerio?->nombre ?? 'Sin ministerio') as $ministerio => $grupo)
            @php($desc = $grupo->first()->ministerio?->descripcion)
            <div class="d-flex align-items-center justify-content-between mb-3 grupo-ministerio">
                <div>
                    <h5 class="mb-0">{{ $ministerio }}</h5>
                    @if ($desc)<small class="text-muted">{{ $desc }}</small>@endif
                </div>
                <span class="badge bg-label-primary">{{ $grupo->count() }} célula(s) · {{ $grupo->sum('integrantes_activos_count') }} integrante(s)</span>
            </div>

            <div class="row g-4 mb-4">
                @foreach ($grupo as $celula)
                    @php($resp = $celula->responsablesActivos->sortBy('numero'))
                    @php($idsResp = $resp->pluck('persona_id')->all())
                    @php($miembros = $celula->integrantesActivos->reject(fn ($i) => in_array($i->persona_id, $idsResp))->sortBy(fn ($i) => $i->persona?->nombre_completo))
                    @php($esServidor = fn ($i) => mb_strtoupper($i->persona?->tipo?->nombre ?? '') === 'SERVIDOR')
                    @php($filas = collect()
                        ->merge($resp->where('cargo', 'LIDER')->map(fn ($r) => ['Tutor', 'tutor', $r->persona?->nombre_completo]))
                        ->merge($resp->where('cargo', 'TIMONEO')->map(fn ($r) => ['Timoteo', 'timoteo', $r->persona?->nombre_completo]))
                        ->merge($miembros->filter($esServidor)->map(fn ($i) => ['Servidor', 'servidor', $i->persona?->nombre_completo]))
                        ->merge($miembros->reject($esServidor)->sortBy(fn ($i) => ($i->persona?->sexo === 'F' ? '1' : '0') . $i->persona?->nombre_completo)->map(fn ($i) => ['Asistente', $i->persona?->sexo === 'F' ? 'asistente-f' : 'asistente', $i->persona?->nombre_completo])))
                    <div class="col-sm-6 col-lg-4 col-xxl-3">
                        <div class="card h-100 celula-card {{ $celula->estado ? '' : 'opacity-75' }}">
                            <div class="franja bg-{{ $celula->estado ? 'primary' : 'secondary' }}"></div>
                            <div class="card-body d-flex flex-column p-3">
                                {{-- Encabezado --}}
                                <div class="d-flex justify-content-between align-items-center mb-2">
                                    <a href="{{ route('celulas.show', $celula) }}" class="text-body fw-semibold text-truncate me-2" title="{{ $celula->nombre }}">{{ $celula->nombre }}</a>
                                    @if ($celula->estado)
                                        <span class="badge bg-label-success">Activa</span>
                                    @else
                                        <span class="badge bg-label-secondary">Inactiva</span>
                                    @endif
                                </div>

                                {{-- Tabla Rol | Nombre --}}
                                <table class="gc-tabla">
                                    <thead>
                                        @forelse ($resp->where('cargo', 'SUPERVISOR') as $r)
                                            <tr class="r-supervisor"><td class="rol">Supervisor</td><td class="nombre">{{ $r->persona?->nombre_completo }}</td></tr>
                                        @empty
                                            <tr class="r-supervisor"><td class="rol">Supervisor</td><td class="nombre vacio">Sin asignar</td></tr>
                                        @endforelse
                                        <tr><th colspan="2">{{ $celula->codigo }}</th></tr>
                                    </thead>
                                    <tbody>
                                        @if ($resp->where('cargo', 'LIDER')->isEmpty())
                                            <tr class="r-tutor"><td class="rol">Tutor</td><td class="nombre vacio">Sin asignar</td></tr>
                                        @endif
                                        @foreach ($filas as [$rol, $clase, $nombre])
                                            <tr class="r-{{ $clase }}"><td class="rol">{{ $rol }}</td><td class="nombre">{{ $nombre }}</td></tr>
                                        @endforeach
                                    </tbody>
                                </table>

                                <div class="mt-auto pt-2 text-end">
                                    <small class="text-muted" title="Tutores, timoteos, servidores y asistentes">{{ $filas->count() }} en total</small>
                                </div>
                            </div>
                            <div class="card-footer border-top py-2 d-flex justify-content-between">
                                <a href="{{ route('celulas.show', $celula) }}" class="btn btn-sm btn-primary">
                                    <i class="bx bx-show me-1"></i> Abrir
                                </a>
                                <div>
                                    @can('celulas.editar')
                                        <a href="{{ route('celulas.edit', $celula) }}" class="btn btn-sm btn-icon btn-outline-primary" title="Editar">
                                            <i class="bx bx-edit-alt"></i>
                                        </a>
                                    @endcan
                                    @can('celulas.eliminar')
                                        <form action="{{ route('celulas.destroy', $celula) }}" method="POST" class="d-inline"
                                              onsubmit="return confirm('¿Eliminar la célula {{ addslashes($celula->nombre) }}?');">
                                            @csrf
                                            @method('DELETE')
                                            <button class="btn btn-sm btn-icon btn-outline-danger" title="Eliminar">
                                                <i class="bx bx-trash"></i>
                                            </button>
                                        </form>
                                    @endcan
                                </div>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        @empty
            <div class="card">
                <div class="card-body text-center text-muted py-5">
                    <i class="bx bx-group bx-lg mb-2 d-block"></i>
                    No se encontraron células.
                </div>
            </div>
        @endforelse

        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
            <small class="text-muted">{{ $celulas->total() }} célula(s)</small>
            @if ($celulas->hasPages())
                {{ $celulas->links() }}
            @endif
        </div>
    @else
        {{-- ===================== VISTA LISTA ===================== --}}
        <div class="card">
            <div class="table-responsive text-nowrap">
                <table class="table table-hover">
                    <thead>
                        <tr>
                            <th>Código</th>
                            <th>Nombre</th>
                            <th>Ministerio</th>
                            <th>Supervisor</th>
                            <th>Tutores</th>
                            <th>Timoneos</th>
                            <th class="text-center">Integrantes</th>
                            <th>Estado</th>
                            <th class="text-end">Acciones</th>
                        </tr>
                    </thead>
                    <tbody class="table-border-bottom-0">
                        @forelse ($celulas as $celula)
                            @php($resp = $celula->responsablesActivos->sortBy('numero'))
                            <tr>
                                <td><a href="{{ route('celulas.show', $celula) }}"><span class="badge bg-label-primary">{{ $celula->codigo }}</span></a></td>
                                <td><a href="{{ route('celulas.show', $celula) }}" class="text-body fw-semibold">{{ $celula->nombre }}</a></td>
                                <td>{{ $celula->ministerio?->nombre }}</td>
                                @foreach (['SUPERVISOR', 'LIDER', 'TIMONEO'] as $cargo)
                                    <td class="small">
                                        @forelse ($resp->where('cargo', $cargo) as $r)
                                            <div>{{ $r->persona?->nombre_completo }}</div>
                                        @empty
                                            <span class="text-muted">—</span>
                                        @endforelse
                                    </td>
                                @endforeach
                                <td class="text-center">{{ $celula->integrantes_activos_count }}</td>
                                <td>
                                    @if ($celula->estado)
                                        <span class="badge bg-label-success">Activa</span>
                                    @else
                                        <span class="badge bg-label-secondary">Inactiva</span>
                                    @endif
                                </td>
                                <td class="text-end">
                                    <a href="{{ route('celulas.show', $celula) }}" class="btn btn-sm btn-icon btn-outline-info" title="Ver integrantes y tutores">
                                        <i class="bx bx-show"></i>
                                    </a>
                                    @can('celulas.editar')
                                        <a href="{{ route('celulas.edit', $celula) }}" class="btn btn-sm btn-icon btn-outline-primary" title="Editar">
                                            <i class="bx bx-edit-alt"></i>
                                        </a>
                                    @endcan
                                    @can('celulas.eliminar')
                                        <form action="{{ route('celulas.destroy', $celula) }}" method="POST" class="d-inline"
                                              onsubmit="return confirm('¿Eliminar la célula {{ addslashes($celula->nombre) }}?');">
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
                                <td colspan="9" class="text-center text-muted py-4">No se encontraron células.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="card-footer d-flex flex-wrap justify-content-between align-items-center gap-2">
                <small class="text-muted">{{ $celulas->total() }} célula(s)</small>
                @if ($celulas->hasPages())
                    {{ $celulas->links() }}
                @endif
            </div>
        </div>
    @endif
@endsection
