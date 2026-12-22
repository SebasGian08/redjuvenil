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
    /* Enlace al final del listado */
    .btn-anadir-persona { align-self: flex-start; border: 0; background: transparent; color: #696cff; font-size: .82rem; font-weight: 600; padding: .45rem .5rem; }
    .btn-anadir-persona:hover, .btn-anadir-persona:focus-visible { text-decoration: underline; }
    /* Quitar fila y arrastrar para trasladar */
    .gc-tabla .btn-quitar-fila { border: 0; background: transparent; color: #ff3e1d; padding: 0 .15rem; line-height: 1; border-radius: .25rem; opacity: .35; flex-shrink: 0; }
    .gc-tabla tr:hover .btn-quitar-fila { opacity: 1; }
    .gc-tabla .btn-quitar-fila:hover { background: rgba(255, 62, 29, .12); }
    .gc-tabla tr[draggable="true"] { cursor: grab; }
    .gc-tabla tr.arrastrando { opacity: .4; }
    .celula-card.destino-activo { outline: 3px dashed #696cff; outline-offset: 2px; background: #f5f5ff; }
    @media (hover: none) { .gc-tabla .btn-quitar-fila { opacity: .8; } }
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
        @php($puedeMover = auth()->user()->can('celulas.editar'))
        @if ($puedeMover && $celulas->isNotEmpty())
            <div class="alert alert-info py-2 small d-flex align-items-center gap-2">
                <i class="bx bx-move"></i>
                <span>Arrastra a un servidor, bautizado o asistente sobre otra célula para trasladarlo. Con la <i class="bx bx-x"></i> lo retiras de la célula.</span>
            </div>
        @endif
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
                    {{-- Cada fila: [rol, clase de color, nombre, url para quitar/retirar, url para trasladar (solo integrantes)] --}}
                    @php($filaResp = fn ($rol, $clase) => fn ($r) => [$rol, $clase, $r->persona?->nombre_completo, route('celulas.responsables.quitar', [$celula, $r]), null])
                    @php($filaInt = fn ($rol, $clase) => fn ($i) => [$rol, is_callable($clase) ? $clase($i) : $clase, $i->persona?->nombre_completo, route('celulas.integrantes.retirar', [$celula, $i]), route('celulas.integrantes.trasladar', [$celula, $i])])
                    @php($filas = collect()
                        ->merge($resp->where('cargo', 'LIDER')->map($filaResp('Tutor', 'tutor')))
                        ->merge($resp->where('cargo', 'TIMONEO')->map($filaResp('Timoteo', 'timoteo')))
                        ->merge($miembros->filter($esServidor)->map($filaInt('Servidor', 'servidor')))
                        ->merge($miembros->reject($esServidor)->sortBy(fn ($i) => ($i->persona?->sexo === 'F' ? '1' : '0') . ($i->persona?->bautizado ? '0' : '1') . $i->persona?->nombre_completo)->map(fn ($i) => $filaInt($i->persona?->bautizado ? 'Bautizado' : 'Asistente', fn ($i) => $i->persona?->sexo === 'F' ? 'asistente-f' : 'asistente')($i))))
                    <div class="col-sm-6 col-lg-4 col-xxl-3">
                        <div class="card h-100 celula-card {{ $celula->estado ? '' : 'opacity-75' }}"
                             @if ($celula->estado) data-destino="{{ $celula->id }}" data-destino-nombre="{{ $celula->nombre }}" @endif>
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
                                            <tr class="r-supervisor">
                                                <td class="rol">Supervisor</td>
                                                <td class="nombre">
                                                    <div class="d-flex align-items-center justify-content-between gap-1">
                                                        <span>{{ $r->persona?->nombre_completo }}</span>
                                                        @can('celulas.editar')
                                                            <button type="button" class="btn-quitar-fila" title="Quitar"
                                                                    data-quitar="{{ route('celulas.responsables.quitar', [$celula, $r]) }}" data-tipo="cargo"
                                                                    data-nombre="{{ $r->persona?->nombre_completo }}" data-rol="supervisor" data-celula="{{ $celula->nombre }}">
                                                                <i class="bx bx-x"></i>
                                                            </button>
                                                        @endcan
                                                    </div>
                                                </td>
                                            </tr>
                                        @empty
                                            <tr class="r-supervisor"><td class="rol">Supervisor</td><td class="nombre vacio">Sin asignar</td></tr>
                                        @endforelse
                                        <tr><th colspan="2">{{ $celula->codigo }}</th></tr>
                                    </thead>
                                    <tbody>
                                        @if ($resp->where('cargo', 'LIDER')->isEmpty())
                                            <tr class="r-tutor"><td class="rol">Tutor</td><td class="nombre vacio">Sin asignar</td></tr>
                                        @endif
                                        @foreach ($filas as [$rol, $clase, $nombre, $urlQuitar, $urlTrasladar])
                                            <tr class="r-{{ $clase }}"
                                                @if ($urlTrasladar && $puedeMover) draggable="true" data-trasladar="{{ $urlTrasladar }}" data-origen="{{ $celula->id }}" data-nombre="{{ $nombre }}" title="Arrastra a otra célula para trasladar" @endif>
                                                <td class="rol">{{ $rol }}</td>
                                                <td class="nombre">
                                                    <div class="d-flex align-items-center justify-content-between gap-1">
                                                        <span>{{ $nombre }}</span>
                                                        @if ($puedeMover)
                                                            <button type="button" class="btn-quitar-fila" title="{{ $urlTrasladar ? 'Retirar de la célula' : 'Quitar del cargo' }}"
                                                                    data-quitar="{{ $urlQuitar }}" data-tipo="{{ $urlTrasladar ? 'integrante' : 'cargo' }}"
                                                                    data-nombre="{{ $nombre }}" data-rol="{{ mb_strtolower($rol) }}" data-celula="{{ $celula->nombre }}">
                                                                <i class="bx bx-x"></i>
                                                            </button>
                                                        @endif
                                                    </div>
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>

                                @if ($puedeMover && $celula->estado)
                                    <button type="button" class="btn-anadir-persona"
                                            data-accion="{{ route('celulas.integrantes.agregar', $celula) }}"
                                            data-celula="{{ $celula->id }}" data-celula-nombre="{{ $celula->nombre }}"
                                            data-ministerio="{{ $celula->ministerio_id }}" data-ministerio-nombre="{{ $celula->ministerio?->nombre }}">
                                        Añadir persona +
                                    </button>
                                @endif

                                <div class="mt-auto pt-2 text-end">
                                    <small class="text-muted" title="Tutores, timoteos, servidores, bautizados y asistentes">{{ $filas->count() }} en total</small>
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

@if ($vista === 'tarjetas' && auth()->user()->can('celulas.editar'))
    @push('scripts')
        {{-- Modal único: retirar integrante, quitar cargo o confirmar traslado --}}
        <div class="modal fade" id="modalMovimiento" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog">
                <form method="POST" class="modal-content" id="form-movimiento">
                    @csrf
                    <input type="hidden" name="celula_destino_id">
                    <div class="modal-header">
                        <h5 class="modal-title" data-mov="titulo"></h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <p class="mb-3" data-mov="texto"></p>
                        <div class="row">
                            <div class="col-md-5 mb-3">
                                <label class="form-label">Fecha <span class="text-danger">*</span></label>
                                <input type="date" name="fecha" class="form-control" value="{{ now()->toDateString() }}" max="{{ now()->toDateString() }}" required>
                            </div>
                            <div class="col-md-7 mb-3">
                                <label class="form-label">Motivo</label>
                                <input type="text" name="motivo" class="form-control" maxlength="250">
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancelar</button>
                        <button type="submit" class="btn" data-mov="boton"></button>
                    </div>
                </form>
            </div>
        </div>

        {{-- Modal: añadir persona a la célula de la tarjeta --}}
        <div class="modal fade" id="modalAnadir" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog">
                <form method="POST" class="modal-content" id="form-anadir">
                    @csrf
                    <div class="modal-header">
                        <h5 class="modal-title">Añadir persona a <span data-anadir="celula"></span></h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label">Persona <span class="text-danger">*</span></label>
                            <select name="persona_id" class="form-select" required data-buscador data-placeholder="Buscar persona...">
                                <option value=""></option>
                            </select>
                            <div class="form-text text-warning" data-anadir="aviso"></div>
                            <div class="form-text">Solo aparecen personas del ministerio <strong data-anadir="ministerio"></strong> que aún no están en esta célula.</div>
                        </div>
                        <div class="row">
                            <div class="col-md-5 mb-3">
                                <label class="form-label">Fecha de ingreso <span class="text-danger">*</span></label>
                                <input type="date" name="fecha" class="form-control" value="{{ now()->toDateString() }}" max="{{ now()->toDateString() }}" required>
                            </div>
                            <div class="col-md-7 mb-3">
                                <label class="form-label">Observaciones</label>
                                <input type="text" name="observaciones" class="form-control" maxlength="250">
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancelar</button>
                        <button type="submit" class="btn btn-primary">Añadir</button>
                    </div>
                </form>
            </div>
        </div>

        <script>
        (function () {
            var PERSONAS = @json($personasAgregar);
            var modalEl = document.getElementById('modalAnadir');
            var modal = new bootstrap.Modal(modalEl);
            var form = document.getElementById('form-anadir');
            var select = form.persona_id;
            var campo = function (n) { return modalEl.querySelector('[data-anadir="' + n + '"]'); };

            document.querySelectorAll('.btn-anadir-persona').forEach(function (btn) {
                btn.addEventListener('click', function () {
                    var d = btn.dataset, celula = Number(d.celula), ministerio = Number(d.ministerio);
                    form.action = d.accion;
                    form.observaciones.value = '';
                    campo('celula').textContent = d.celulaNombre;
                    campo('ministerio').textContent = d.ministerioNombre;

                    // Personas del ministerio que aún no están en esta célula
                    select.length = 1;
                    PERSONAS.forEach(function (p) {
                        if (p.ministerios.indexOf(ministerio) === -1 || p.celula_id === celula || p.cargos.indexOf(celula) !== -1) return;
                        var o = new Option(p.nombre + (p.celula ? ' — en ' + p.celula : ''), p.id);
                        o.dataset.otra = p.celula || '';
                        select.add(o);
                    });
                    select.value = '';
                    select.dispatchEvent(new Event('change'));
                    modal.show();
                });
            });

            select.addEventListener('change', function () {
                var o = select.selectedOptions[0], otra = o ? o.dataset.otra : '';
                campo('aviso').textContent = otra ? '⚠ Está en la célula ' + otra + '. Se registrará como traslado a esta célula.' : '';
            });
        })();
        </script>

        <script>
        (function () {
            var modalEl = document.getElementById('modalMovimiento');
            var modal = new bootstrap.Modal(modalEl);
            var form = document.getElementById('form-movimiento');
            var campo = function (n) { return modalEl.querySelector('[data-mov="' + n + '"]'); };

            function abrir(opc) {
                form.action = opc.accion;
                form.celula_destino_id.value = opc.destino || '';
                form.celula_destino_id.disabled = !opc.destino;
                form.motivo.value = '';
                campo('titulo').textContent = opc.titulo;
                campo('texto').innerHTML = opc.texto;
                var b = campo('boton');
                b.textContent = opc.boton;
                b.className = 'btn ' + opc.clase;
                modal.show();
            }

            function esc(t) { var d = document.createElement('div'); d.textContent = t; return d.innerHTML; }

            // Quitar / retirar desde la tarjeta
            document.querySelectorAll('.btn-quitar-fila').forEach(function (btn) {
                btn.addEventListener('click', function (e) {
                    e.stopPropagation();
                    var d = btn.dataset, integrante = d.tipo === 'integrante';
                    abrir({
                        accion: d.quitar,
                        titulo: integrante ? 'Retirar de la célula' : 'Quitar del cargo',
                        texto: integrante
                            ? '<strong>' + esc(d.nombre) + '</strong> dejará de ser integrante de <strong>' + esc(d.celula) + '</strong>. Su paso por la célula queda en el historial.'
                            : '<strong>' + esc(d.nombre) + '</strong> dejará de ser ' + esc(d.rol) + ' de <strong>' + esc(d.celula) + '</strong>. Queda en el historial.',
                        boton: integrante ? 'Retirar' : 'Quitar',
                        clase: 'btn-danger'
                    });
                });
            });

            // Arrastrar un integrante a otra célula
            var arrastrado = null;
            document.querySelectorAll('.gc-tabla tr[data-trasladar]').forEach(function (fila) {
                fila.addEventListener('dragstart', function (e) {
                    arrastrado = fila;
                    fila.classList.add('arrastrando');
                    e.dataTransfer.effectAllowed = 'move';
                    e.dataTransfer.setData('text/plain', fila.dataset.nombre);
                });
                fila.addEventListener('dragend', function () {
                    fila.classList.remove('arrastrando');
                    document.querySelectorAll('.destino-activo').forEach(function (c) { c.classList.remove('destino-activo'); });
                    arrastrado = null;
                });
            });

            document.querySelectorAll('.celula-card[data-destino]').forEach(function (tarjeta) {
                var valido = function () { return arrastrado && arrastrado.dataset.origen !== tarjeta.dataset.destino; };
                tarjeta.addEventListener('dragover', function (e) {
                    if (!valido()) return;
                    e.preventDefault();
                    e.dataTransfer.dropEffect = 'move';
                    tarjeta.classList.add('destino-activo');
                });
                tarjeta.addEventListener('dragleave', function (e) {
                    if (!tarjeta.contains(e.relatedTarget)) tarjeta.classList.remove('destino-activo');
                });
                tarjeta.addEventListener('drop', function (e) {
                    if (!valido()) return;
                    e.preventDefault();
                    tarjeta.classList.remove('destino-activo');
                    abrir({
                        accion: arrastrado.dataset.trasladar,
                        destino: tarjeta.dataset.destino,
                        titulo: 'Trasladar integrante',
                        texto: '¿Trasladar a <strong>' + esc(arrastrado.dataset.nombre) + '</strong> a <strong>' + esc(tarjeta.dataset.destinoNombre) + '</strong>?',
                        boton: 'Trasladar',
                        clase: 'btn-primary'
                    });
                });
            });

            // El botón de confirmar queda listo para Enter
            modalEl.addEventListener('shown.bs.modal', function () { campo('boton').focus(); });
        })();
        </script>
    @endpush
@endif
