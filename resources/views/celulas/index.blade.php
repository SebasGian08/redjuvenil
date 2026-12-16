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
                    @php($miembros = $celula->integrantesActivos->sortBy(fn ($i) => $i->persona?->nombre_completo)->values())
                    <div class="col-sm-6 col-lg-4 col-xxl-3">
                        <div class="card h-100 celula-card {{ $celula->estado ? '' : 'opacity-75' }}">
                            <div class="franja bg-{{ $celula->estado ? 'primary' : 'secondary' }}"></div>
                            <div class="card-body d-flex flex-column">
                                {{-- Encabezado --}}
                                <div class="d-flex justify-content-between align-items-start mb-2">
                                    <span class="badge bg-label-primary">{{ $celula->codigo }}</span>
                                    @if ($celula->estado)
                                        <span class="badge bg-label-success">Activa</span>
                                    @else
                                        <span class="badge bg-label-secondary">Inactiva</span>
                                    @endif
                                </div>
                                <h5 class="card-title mb-3">
                                    <a href="{{ route('celulas.show', $celula) }}" class="text-body stretched-link-off">{{ $celula->nombre }}</a>
                                </h5>

                                {{-- Tutores y timoneos --}}
                                @foreach (\App\Models\Celula::CARGOS as $cargo => [$singular, $plural])
                                    @php($lista = $resp->where('cargo', $cargo))
                                    <div class="mb-2">
                                        <div class="text-uppercase text-muted resp-label mb-1">
                                            {{ $plural }}
                                        </div>
                                        @forelse ($lista as $r)
                                            <div class="small fw-semibold">{{ $r->persona?->nombre_completo }}</div>
                                        @empty
                                            <div class="small text-muted">Sin asignar</div>
                                        @endforelse
                                    </div>
                                @endforeach

                                {{-- Integrantes --}}
                                <div class="mt-auto pt-3 border-top d-flex justify-content-between align-items-center">
                                    <div class="d-flex align-items-center avatar-group">
                                        @foreach ($miembros->take(5) as $i)
                                            <div class="avatar avatar-sm" title="{{ $i->persona?->nombre_completo }}">
                                                <span class="avatar-initial rounded-circle bg-label-{{ ['primary', 'success', 'info', 'warning', 'danger'][$loop->index % 5] }}">
                                                    {{ mb_strtoupper(mb_substr($i->persona?->nombres ?? '?', 0, 1) . mb_substr($i->persona?->apellido_paterno ?? '', 0, 1)) }}
                                                </span>
                                            </div>
                                        @endforeach
                                        @if ($miembros->count() > 5)
                                            <div class="avatar avatar-sm" title="{{ $miembros->count() - 5 }} más">
                                                <span class="avatar-initial rounded-circle bg-secondary">+{{ $miembros->count() - 5 }}</span>
                                            </div>
                                        @endif
                                        @if ($miembros->isEmpty())
                                            <small class="text-muted">Sin integrantes</small>
                                        @endif
                                    </div>
                                    <div class="text-end">
                                        <span class="fs-5 fw-bold">{{ $celula->integrantes_activos_count }}</span>
                                        <small class="d-block text-muted lh-1">integrantes</small>
                                    </div>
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
                                @foreach (['LIDER', 'TIMONEO'] as $cargo)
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
                                <td colspan="8" class="text-center text-muted py-4">No se encontraron células.</td>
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
