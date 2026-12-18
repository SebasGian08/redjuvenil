@extends('layouts.app')

@section('title', $celula->nombre)

@php($puedeEditar = auth()->user()->can('celulas.editar'))
@php($hoy = now()->toDateString())
@php($idsIntegrantes = $integrantes->pluck('persona_id')->all())

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
        <h4 class="fw-bold mb-0">
            <span class="text-muted fw-light">Congregación / <a href="{{ route('celulas.index') }}">Células</a> /</span>
            {{ $celula->nombre }}
        </h4>
        <div class="d-flex gap-2">
            <a href="{{ route('celulas.index') }}" class="btn btn-outline-secondary">
                <i class="bx bx-arrow-back me-1"></i> Regresar al listado
            </a>
            @if ($puedeEditar)
                <a href="{{ route('celulas.edit', $celula) }}" class="btn btn-outline-primary">
                    <i class="bx bx-edit-alt me-1"></i> Editar célula
                </a>
            @endif
        </div>
    </div>

    {{-- Resumen --}}
    <div class="card mb-4">
        <div class="card-body d-flex flex-wrap gap-4 align-items-center">
            <div class="d-flex align-items-center">
                <div class="avatar avatar-lg me-3">
                    <span class="avatar-initial rounded bg-label-primary"><i class="bx bx-group bx-md"></i></span>
                </div>
                <div>
                    <h5 class="mb-0">{{ $celula->nombre }}</h5>
                    <span class="badge bg-label-primary">{{ $celula->codigo }}</span>
                    @if ($celula->estado)
                        <span class="badge bg-label-success">Activa</span>
                    @else
                        <span class="badge bg-label-secondary">Inactiva</span>
                    @endif
                </div>
            </div>
            <div>
                <small class="text-muted d-block">Ministerio</small>
                <strong>{{ $celula->ministerio?->nombre }}</strong>
                <small class="text-muted">{{ $celula->ministerio?->descripcion }}</small>
            </div>
            <div>
                <small class="text-muted d-block">Integrantes</small>
                <strong class="fs-5">{{ $integrantes->count() }}</strong>
            </div>
            <div>
                <small class="text-muted d-block">Supervisores / Tutores / Timoneos</small>
                <strong class="fs-5">{{ count($responsables['SUPERVISOR']) }} / {{ count($responsables['LIDER']) }} / {{ count($responsables['TIMONEO']) }}</strong>
            </div>
        </div>
    </div>

    {{-- Supervisores, tutores y timoneos (cantidad libre) --}}
    <div class="row">
        @foreach (\App\Models\Celula::CARGOS as $cargo => [$singular, $plural])
            @php($lista = $responsables[$cargo])
            @php($color = ['SUPERVISOR' => 'warning', 'LIDER' => 'primary', 'TIMONEO' => 'info'][$cargo] ?? 'secondary')
            <div class="col-lg-4 mb-4">
                <div class="card h-100">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h5 class="mb-0">{{ $plural }} <span class="badge bg-label-{{ $color }}">{{ $lista->count() }}</span></h5>
                        @if ($puedeEditar)
                            <button type="button" class="btn btn-sm btn-outline-{{ $color }}" data-bs-toggle="modal" data-bs-target="#modalResponsable"
                                    data-cargo="{{ $cargo }}" data-titulo="Agregar {{ mb_strtolower($singular) }}" data-reemplaza="" data-actual="">
                                <i class="bx bx-user-plus me-1"></i> Agregar {{ mb_strtolower($singular) }}
                            </button>
                        @endif
                    </div>
                    <ul class="list-group list-group-flush">
                        @forelse ($lista as $r)
                            <li class="list-group-item d-flex justify-content-between align-items-center">
                                <div class="d-flex align-items-center">
                                    <div class="avatar avatar-sm me-2">
                                        <span class="avatar-initial rounded-circle bg-label-{{ $color }}">{{ mb_strtoupper(mb_substr($r->persona?->nombres ?? '?', 0, 1)) }}</span>
                                    </div>
                                    <div>
                                        <strong>{{ $r->persona?->nombre_completo }}</strong>
                                        <small class="d-block text-muted">Desde {{ $r->fecha_inicio->format('d/m/Y') }}</small>
                                    </div>
                                </div>
                                @if ($puedeEditar)
                                    <div class="dropdown">
                                        <button class="btn p-0" type="button" data-bs-toggle="dropdown"><i class="bx bx-dots-vertical-rounded"></i></button>
                                        <div class="dropdown-menu dropdown-menu-end">
                                            <a class="dropdown-item" href="javascript:void(0);" data-bs-toggle="modal" data-bs-target="#modalResponsable"
                                               data-cargo="{{ $cargo }}" data-titulo="Reemplazar {{ mb_strtolower($singular) }}"
                                               data-reemplaza="{{ $r->id }}" data-actual="{{ $r->persona?->nombre_completo }}">
                                                <i class="bx bx-transfer me-1"></i> Reemplazar
                                            </a>
                                            <a class="dropdown-item text-danger" href="javascript:void(0);" data-bs-toggle="modal" data-bs-target="#modalQuitar"
                                               data-action="{{ route('celulas.responsables.quitar', [$celula, $r]) }}"
                                               data-texto="{{ $r->persona?->nombre_completo }} dejará de ser {{ mb_strtolower($singular) }} de esta célula.">
                                                <i class="bx bx-user-minus me-1"></i> Quitar
                                            </a>
                                        </div>
                                    </div>
                                @endif
                            </li>
                        @empty
                            <li class="list-group-item text-muted">Sin {{ mb_strtolower($plural) }} asignados.</li>
                        @endforelse
                    </ul>
                </div>
            </div>
        @endforeach
    </div>

    {{-- Integrantes --}}
    <div class="card mb-4">
        <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
            <h5 class="mb-0">Integrantes <span class="badge bg-label-primary">{{ $integrantes->count() }}</span></h5>
            @if ($puedeEditar)
                <button type="button" class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#modalAgregar">
                    <i class="bx bx-user-plus me-1"></i> Agregar integrante
                </button>
            @endif
        </div>
        <div class="table-responsive text-nowrap">
            <table class="table table-hover">
                <thead>
                    <tr>
                        <th>Nombre</th>
                        <th>Tipo</th>
                        <th>Celular</th>
                        <th>Desde</th>
                        @if ($puedeEditar)<th class="text-end">Acciones</th>@endif
                    </tr>
                </thead>
                <tbody class="table-border-bottom-0">
                    @forelse ($integrantes as $i)
                        <tr>
                            <td><strong>{{ $i->persona?->nombre_completo }}</strong></td>
                            <td><span class="badge bg-label-secondary">{{ $i->persona?->tipo?->nombre }}</span></td>
                            <td>{{ $i->persona?->celular ?: '—' }}</td>
                            <td>{{ $i->fecha_inicio->format('d/m/Y') }}</td>
                            @if ($puedeEditar)
                                <td class="text-end">
                                    <button type="button" class="btn btn-sm btn-outline-info" data-bs-toggle="modal" data-bs-target="#modalTrasladar"
                                            data-action="{{ route('celulas.integrantes.trasladar', [$celula, $i]) }}"
                                            data-nombre="{{ $i->persona?->nombre_completo }}">
                                        <i class="bx bx-transfer"></i> Trasladar
                                    </button>
                                    <button type="button" class="btn btn-sm btn-outline-danger" data-bs-toggle="modal" data-bs-target="#modalRetirar"
                                            data-action="{{ route('celulas.integrantes.retirar', [$celula, $i]) }}"
                                            data-nombre="{{ $i->persona?->nombre_completo }}">
                                        <i class="bx bx-user-minus"></i> Retirar
                                    </button>
                                </td>
                            @endif
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="text-center text-muted py-4">Esta célula aún no tiene integrantes.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

@endsection

@if ($puedeEditar)
@push('scripts')
    {{-- Modal: agregar integrante --}}
    <div class="modal fade" id="modalAgregar" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog">
            <form method="POST" action="{{ route('celulas.integrantes.agregar', $celula) }}" class="modal-content">
                @csrf
                <div class="modal-header">
                    <h5 class="modal-title">Agregar integrante</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Persona <span class="text-danger">*</span></label>
                        <input type="text" class="form-control mb-2" placeholder="Escribe para filtrar..." data-filtrar="#agregar-persona">
                        <select name="persona_id" id="agregar-persona" class="form-select" size="8" required>
                            @foreach ($personasMinisterio as $p)
                                @continue(in_array($p->id, $idsIntegrantes))
                                @php($otra = $celulaDePersona[$p->id] ?? null)
                                <option value="{{ $p->id }}" data-otra="{{ $otra?->nombre }}">
                                    {{ $p->nombre_completo }}{{ $otra ? '  — en ' . $otra->codigo : '' }}
                                </option>
                            @endforeach
                        </select>
                        <div class="form-text" id="agregar-aviso"></div>
                        <div class="form-text">
                            Solo aparecen personas del ministerio <strong>{{ $celula->ministerio?->nombre }}</strong>.
                            @if ($personasMinisterio->isEmpty())
                                <span class="text-warning">Aún no hay personas en este ministerio: asígnalo desde Personas.</span>
                            @endif
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-5 mb-3">
                            <label class="form-label">Fecha de ingreso <span class="text-danger">*</span></label>
                            <input type="date" name="fecha" class="form-control" value="{{ $hoy }}" max="{{ $hoy }}" required>
                        </div>
                        <div class="col-md-7 mb-3">
                            <label class="form-label">Observaciones</label>
                            <input type="text" name="observaciones" class="form-control" maxlength="250">
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-primary">Agregar</button>
                </div>
            </form>
        </div>
    </div>

    {{-- Modal: asignar / cambiar responsable --}}
    <div class="modal fade" id="modalResponsable" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog">
            <form method="POST" action="{{ route('celulas.responsables.asignar', $celula) }}" class="modal-content">
                @csrf
                <input type="hidden" name="cargo">
                <input type="hidden" name="reemplaza_id">
                <div class="modal-header">
                    <h5 class="modal-title" data-campo="titulo"></h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="alert alert-warning small d-none" data-campo="aviso-actual"></div>
                    <div class="mb-3">
                        <label class="form-label">Persona <span class="text-danger">*</span></label>
                        <input type="text" class="form-control mb-2" placeholder="Escribe para filtrar..." data-filtrar="#responsable-persona">
                        <select name="persona_id" id="responsable-persona" class="form-select" size="8" required>
                            @foreach ($personas as $p)
                                <option value="{{ $p->id }}">{{ $p->nombre_completo }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="row">
                        <div class="col-md-5 mb-3">
                            <label class="form-label">Desde <span class="text-danger">*</span></label>
                            <input type="date" name="fecha" class="form-control" value="{{ $hoy }}" max="{{ $hoy }}" required>
                        </div>
                        <div class="col-md-7 mb-3">
                            <label class="form-label">Motivo / observación</label>
                            <input type="text" name="motivo" class="form-control" maxlength="250">
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-primary">Guardar</button>
                </div>
            </form>
        </div>
    </div>

    {{-- Modal: trasladar --}}
    <div class="modal fade" id="modalTrasladar" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog">
            <form method="POST" class="modal-content">
                @csrf
                <div class="modal-header">
                    <h5 class="modal-title">Trasladar a <span data-campo="nombre"></span></h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Célula de destino <span class="text-danger">*</span></label>
                        <select name="celula_destino_id" class="form-select" required>
                            <option value="">— Seleccionar —</option>
                            @foreach ($otrasCelulas as $c)
                                <option value="{{ $c->id }}">{{ $c->codigo }} — {{ $c->nombre }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="row">
                        <div class="col-md-5 mb-3">
                            <label class="form-label">Fecha <span class="text-danger">*</span></label>
                            <input type="date" name="fecha" class="form-control" value="{{ $hoy }}" max="{{ $hoy }}" required>
                        </div>
                        <div class="col-md-7 mb-3">
                            <label class="form-label">Motivo</label>
                            <input type="text" name="motivo" class="form-control" maxlength="250">
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-info">Trasladar</button>
                </div>
            </form>
        </div>
    </div>

    {{-- Modal: retirar integrante --}}
    <div class="modal fade" id="modalRetirar" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog">
            <form method="POST" class="modal-content">
                @csrf
                <div class="modal-header">
                    <h5 class="modal-title">Retirar a <span data-campo="nombre"></span></h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <p class="text-muted small">La persona dejará de ser integrante de esta célula. Su paso por la célula queda en el historial.</p>
                    <div class="row">
                        <div class="col-md-5 mb-3">
                            <label class="form-label">Fecha de retiro <span class="text-danger">*</span></label>
                            <input type="date" name="fecha" class="form-control" value="{{ $hoy }}" max="{{ $hoy }}" required>
                        </div>
                        <div class="col-md-7 mb-3">
                            <label class="form-label">Motivo</label>
                            <input type="text" name="motivo" class="form-control" maxlength="250">
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-danger">Retirar</button>
                </div>
            </form>
        </div>
    </div>

    {{-- Modal: dejar puesto vacante --}}
    <div class="modal fade" id="modalQuitar" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog">
            <form method="POST" class="modal-content">
                @csrf
                <div class="modal-header">
                    <h5 class="modal-title">Quitar responsable</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <p data-campo="texto"></p>
                    <div class="row">
                        <div class="col-md-5 mb-3">
                            <label class="form-label">Hasta <span class="text-danger">*</span></label>
                            <input type="date" name="fecha" class="form-control" value="{{ $hoy }}" max="{{ $hoy }}" required>
                        </div>
                        <div class="col-md-7 mb-3">
                            <label class="form-label">Motivo</label>
                            <input type="text" name="motivo" class="form-control" maxlength="250">
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-danger">Quitar</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        // Pasa los datos del botón que abrió el modal (acción del formulario y textos).
        ['modalTrasladar', 'modalRetirar', 'modalQuitar', 'modalResponsable'].forEach(function (id) {
            var modal = document.getElementById(id);
            modal.addEventListener('show.bs.modal', function (e) {
                var b = e.relatedTarget;
                if (!b) return;
                var form = modal.querySelector('form');
                if (b.dataset.action) form.action = b.dataset.action;
                modal.querySelectorAll('[data-campo]').forEach(function (el) {
                    var clave = el.dataset.campo;
                    if (clave === 'aviso-actual') {
                        el.classList.toggle('d-none', !b.dataset.actual);
                        el.textContent = b.dataset.actual ? b.dataset.actual + ' dejará el cargo y pasará al historial.' : '';
                    } else if (b.dataset[clave] !== undefined) {
                        el.textContent = b.dataset[clave];
                    }
                });
                if (form.cargo) { form.cargo.value = b.dataset.cargo; form.reemplaza_id.value = b.dataset.reemplaza || ""; }
            });
        });

        // Filtro de texto para las listas de personas.
        document.querySelectorAll('[data-filtrar]').forEach(function (input) {
            var select = document.querySelector(input.dataset.filtrar);
            input.addEventListener('input', function () {
                var t = input.value.toLowerCase().normalize('NFD').replace(/[̀-ͯ]/g, '');
                Array.from(select.options).forEach(function (o) {
                    var texto = o.text.toLowerCase().normalize('NFD').replace(/[̀-ͯ]/g, '');
                    o.hidden = t !== '' && texto.indexOf(t) === -1;
                });
            });
        });

        // Aviso si la persona elegida ya está en otra célula.
        var selAgregar = document.getElementById('agregar-persona');
        selAgregar.addEventListener('change', function () {
            var otra = selAgregar.selectedOptions[0] ? selAgregar.selectedOptions[0].dataset.otra : '';
            var aviso = document.getElementById('agregar-aviso');
            aviso.className = 'form-text' + (otra ? ' text-warning' : '');
            aviso.textContent = otra ? '⚠ Está en la célula ' + otra + '. Se registrará como traslado a esta célula.' : '';
        });
    </script>
@endpush
@endif
