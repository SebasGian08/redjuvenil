@extends('layouts.app')

@section('title', 'Seguimiento')

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
        <h4 class="fw-bold mb-0"><span class="text-muted fw-light">Congregación /</span> Seguimiento</h4>
    </div>

    @include('seguimiento.partials.pestanas', ['activa' => 'integrantes'])

    @if ($celulas->isEmpty())
        <div class="card">
            <div class="card-body text-center py-5">
                <i class="bx bx-user-voice bx-lg text-muted d-block mb-2"></i>
                <h5>No tienes células asignadas</h5>
                <p class="text-muted mb-0">
                    El seguimiento lo registran los <strong>tutores y timoneos</strong> de cada célula.<br>
                    Para verlo aquí, tu usuario debe estar vinculado a una persona que sea tutor o timoneo de una célula activa.
                </p>
            </div>
        </div>
    @else
        {{-- Selector de célula --}}
        <div class="card mb-4">
            <div class="card-body py-3 d-flex flex-wrap align-items-center gap-3">
                <form method="GET" class="d-flex align-items-center gap-2 flex-grow-1" style="max-width: 520px;">
                    <label class="form-label mb-0 text-nowrap" for="sel-celula">Célula</label>
                    <select id="sel-celula" name="celula" class="form-select" onchange="this.form.submit()">
                        @foreach ($celulas->groupBy(fn ($c) => $c->ministerio?->nombre ?? 'Sin ministerio') as $ministerio => $grupo)
                            <optgroup label="{{ $ministerio }}">
                                @foreach ($grupo as $c)
                                    <option value="{{ $c->id }}" @selected($celula->id === $c->id)>{{ $c->nombre }} ({{ $c->codigo }})</option>
                                @endforeach
                            </optgroup>
                        @endforeach
                    </select>
                </form>
                <div class="d-flex flex-wrap gap-2 ms-auto">
                    <span class="badge bg-label-secondary fs-6">{{ $resumen['total'] }} integrantes</span>
                    <span class="badge bg-label-success fs-6" title="Contactados en los últimos {{ \App\Http\Controllers\SeguimientoController::DIAS_AL_DIA }} días">
                        <i class="bx bx-check-circle"></i> {{ $resumen['al_dia'] }} al día
                    </span>
                    <span class="badge bg-label-warning fs-6" title="Entre {{ \App\Http\Controllers\SeguimientoController::DIAS_AL_DIA + 1 }} y {{ \App\Http\Controllers\SeguimientoController::DIAS_ATENCION }} días sin contacto">
                        <i class="bx bx-time-five"></i> {{ $resumen['atencion'] }} por contactar
                    </span>
                    <span class="badge bg-label-danger fs-6" title="Más de {{ \App\Http\Controllers\SeguimientoController::DIAS_ATENCION }} días o nunca contactados">
                        <i class="bx bx-error-circle"></i> {{ $resumen['pendiente'] }} pendientes
                    </span>
                    <span class="badge bg-label-primary fs-6"><i class="bx bx-calendar"></i> {{ $resumen['mes'] }} este mes</span>
                </div>
            </div>
        </div>

        {{-- Integrantes --}}
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h5 class="mb-0">{{ $celula->nombre }} <small class="text-muted">· {{ $celula->ministerio?->nombre }}</small></h5>
                <small class="text-muted">Ordenado por quien lleva más tiempo sin contacto</small>
            </div>
            <div class="table-responsive text-nowrap">
                <table class="table table-hover align-middle">
                    <thead>
                        <tr>
                            <th>Integrante</th>
                            <th>Celular</th>
                            <th>Último contacto</th>
                            <th class="text-center">Contactos</th>
                            <th class="text-end">Acciones</th>
                        </tr>
                    </thead>
                    <tbody class="table-border-bottom-0">
                        @forelse ($integrantes as $i)
                            @php($p = $i->persona)
                            <tr>
                                <td>
                                    <div class="d-flex align-items-center">
                                        <div class="avatar avatar-sm me-2">
                                            <span class="avatar-initial rounded-circle bg-label-{{ $i->semaforo }}">
                                                {{ mb_strtoupper(mb_substr($p?->nombres ?? '?', 0, 1) . mb_substr((string) $p?->apellido_paterno, 0, 1)) }}
                                            </span>
                                        </div>
                                        <a href="{{ route('seguimiento.persona', [$celula, $p]) }}" class="text-body fw-semibold">{{ $p?->nombre_completo }}</a>
                                    </div>
                                </td>
                                <td>
                                    @if ($p?->celular)
                                        @php($digitos = preg_replace('/\D/', '', $p->celular))
                                        <a href="https://wa.me/{{ strlen($digitos) === 9 ? '51' . $digitos : $digitos }}" target="_blank" rel="noopener" title="Abrir WhatsApp">
                                            <i class="bx bxl-whatsapp text-success"></i> {{ $p->celular }}
                                        </a>
                                    @else
                                        <span class="text-muted">—</span>
                                    @endif
                                </td>
                                <td>
                                    @if ($i->ultimo_contacto)
                                        <span class="badge bg-label-{{ $i->semaforo }}">
                                            {{ $i->dias_sin_contacto === 0 ? 'Hoy' : 'Hace ' . $i->dias_sin_contacto . ' día(s)' }}
                                        </span>
                                        <small class="text-muted ms-1">{{ $i->ultimo_contacto->format('d/m/Y') }} · {{ $i->tipo_ultimo }}</small>
                                    @else
                                        <span class="badge bg-label-danger">Sin seguimiento</span>
                                    @endif
                                </td>
                                <td class="text-center">{{ $i->total_contactos }}</td>
                                <td class="text-end">
                                    @can('seguimientos.crear')
                                        <button type="button" class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#modalSeguimiento"
                                                data-celula="{{ $celula->id }}" data-persona="{{ $p?->id }}" data-nombre="{{ $p?->nombre_completo }}">
                                            <i class="bx bx-plus me-1"></i> Registrar
                                        </button>
                                    @endcan
                                    <a href="{{ route('seguimiento.persona', [$celula, $p]) }}" class="btn btn-sm btn-icon btn-outline-secondary" title="Ver historial">
                                        <i class="bx bx-history"></i>
                                    </a>
                                </td>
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

        @can('seguimientos.crear')
            @include('seguimiento.partials.modal')
        @endcan
    @endif
@endsection
