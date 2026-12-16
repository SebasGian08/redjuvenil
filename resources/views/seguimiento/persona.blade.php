@extends('layouts.app')

@section('title', 'Seguimiento de ' . $persona->nombre_completo)

@section('content')
    <h4 class="fw-bold mb-3">
        <span class="text-muted fw-light">
            <a href="{{ route('seguimiento.index', ['celula' => $celula->id]) }}">Seguimiento</a> / {{ $celula->nombre }} /
        </span>
        {{ $persona->nombre_completo }}
    </h4>

    <div class="row">
        {{-- Datos del integrante --}}
        <div class="col-lg-4 mb-4">
            <div class="card">
                <div class="card-body text-center pt-4">
                    <div class="avatar mx-auto mb-3" style="width:4.5rem;height:4.5rem;">
                        <span class="avatar-initial rounded-circle bg-label-primary fs-3">
                            {{ mb_strtoupper(mb_substr($persona->nombres, 0, 1) . mb_substr((string) $persona->apellido_paterno, 0, 1)) }}
                        </span>
                    </div>
                    <h5 class="mb-1">{{ $persona->nombre_completo }}</h5>
                    <span class="badge bg-label-secondary">{{ $persona->tipo?->nombre }}</span>
                    @unless ($esIntegranteActual)
                        <span class="badge bg-label-warning">Ya no es integrante</span>
                    @endunless
                </div>
                <ul class="list-group list-group-flush small">
                    <li class="list-group-item d-flex justify-content-between"><span class="text-muted">Célula</span><span>{{ $celula->nombre }}</span></li>
                    <li class="list-group-item d-flex justify-content-between"><span class="text-muted">En la célula desde</span><span>{{ $integracion->fecha_inicio?->format('d/m/Y') }}</span></li>
                    <li class="list-group-item d-flex justify-content-between"><span class="text-muted">Celular</span><span>{{ $persona->celular ?: '—' }}</span></li>
                    @if ($persona->fecha_nacimiento)
                        <li class="list-group-item d-flex justify-content-between"><span class="text-muted">Edad</span><span>{{ $persona->edad }} años</span></li>
                    @endif
                    <li class="list-group-item d-flex justify-content-between"><span class="text-muted">Dirección</span><span class="text-end">{{ $persona->direccion ?: '—' }}</span></li>
                    <li class="list-group-item d-flex justify-content-between"><span class="text-muted">Contactos registrados</span><strong>{{ $registros->count() }}</strong></li>
                </ul>
                @if ($esIntegranteActual)
                    @can('seguimientos.crear')
                        <div class="card-body">
                            <button type="button" class="btn btn-primary w-100" data-bs-toggle="modal" data-bs-target="#modalSeguimiento"
                                    data-celula="{{ $celula->id }}" data-persona="{{ $persona->id }}" data-nombre="{{ $persona->nombre_completo }}">
                                <i class="bx bx-plus me-1"></i> Registrar seguimiento
                            </button>
                        </div>
                    @endcan
                @endif
            </div>
        </div>

        {{-- Historial --}}
        <div class="col-lg-8">
            <h5 class="mb-3">Historial de seguimiento</h5>
            @forelse ($registros as $s)
                @include('seguimiento.partials.registro', ['s' => $s])
            @empty
                <div class="card">
                    <div class="card-body text-center text-muted py-5">
                        <i class="bx bx-message-square-dots bx-lg d-block mb-2"></i>
                        Aún no hay seguimientos registrados para esta persona.
                    </div>
                </div>
            @endforelse
        </div>
    </div>

    @include('seguimiento.partials.modal')
@endsection
