@extends('layouts.app')

@section('title', 'Verificar registro')

@php($aprobado = $registro->estado === 'APROBADO')

@section('content')
    <h4 class="fw-bold mb-3">
        <span class="text-muted fw-light">Congregación / <a href="{{ route('censo.registros.index') }}">{{ \App\Models\CensoRegistro::NOMBRE }}</a> /</span>
        {{ $registro->nombre_completo }}
    </h4>

    @if ($registro->estado !== 'PENDIENTE')
        <div class="alert alert-{{ $aprobado ? 'success' : 'warning' }}">
            {{ $aprobado ? 'Aprobado' : 'Rechazado' }} por {{ $registro->revisor?->username }} el {{ $registro->fecha_revision?->format('d/m/Y H:i') }}.
            @if ($registro->motivo_rechazo) Motivo: {{ $registro->motivo_rechazo }} @endif
            @if ($aprobado && $registro->persona && ! $registro->persona->trashed())
                @can('personas.editar')<a href="{{ route('personas.edit', $registro->persona) }}">Ver persona</a>@endcan
            @endif
        </div>
    @endif

    <form method="POST" action="{{ route('censo.registros.aprobar', $registro) }}" id="form-aprobar">
        @csrf
        <div class="card mb-4">
            <h5 class="card-header">Datos enviados</h5>
            <div class="card-body">
                <fieldset @disabled($aprobado)>
                    @include('censo.campos')
                </fieldset>
                @unless ($aprobado)
                    <div class="form-text">Puedes corregir lo que haga falta antes de aprobar.</div>
                @endunless
            </div>
        </div>

        @unless ($aprobado)
            {{-- Con coincidencias no se marca nada: hay que decidir para no duplicar --}}
            @php($elegido = $errors->any() ? (string) old('persona_id') : ($coincidencias->isEmpty() ? '' : null))
            @php($puedeEditar = auth()->user()->can('personas.editar'))
            <div class="card mb-4">
                <h5 class="card-header">¿Ya está en Personas?</h5>
                <div class="card-body">
                    @if ($coincidencias->isNotEmpty())
                        <p>Se parece a {{ $coincidencias->count() }} persona(s) ya registrada(s). Elige si es una de ellas o si es nueva.</p>
                    @endif

                    @foreach ($coincidencias as $p)
                        <div class="form-check mb-3">
                            <input class="form-check-input" type="radio" name="persona_id" id="persona-{{ $p->id }}" value="{{ $p->id }}" required
                                   @checked((string) $elegido === (string) $p->id) @disabled(! $puedeEditar)>
                            <label class="form-check-label" for="persona-{{ $p->id }}">
                                Es <strong>{{ $p->nombre_completo }}</strong>: actualizar sus datos<br>
                                <small class="text-muted">
                                    {{ $p->tipo?->nombre }}
                                    · Red: {{ $p->ministeriosActivos->pluck('nombre')->implode(', ') ?: 'sin dato' }}
                                    · Nacimiento: {{ $p->fecha_nacimiento?->format('d/m/Y') ?? 'sin dato' }}
                                    · Celular: {{ $p->celular ?: 'sin dato' }}
                                    · Dirección: {{ $p->direccion ?: 'sin dato' }}
                                </small>
                            </label>
                        </div>
                    @endforeach

                    <div class="form-check mb-3">
                        <input class="form-check-input" type="radio" name="persona_id" id="persona-nueva" value="" required @checked($elegido === '')>
                        <label class="form-check-label" for="persona-nueva">
                            Es una <strong>persona nueva</strong>{{ $coincidencias->isEmpty() ? ' (no se encontró a nadie con ese nombre o celular)' : '' }}
                        </label>
                    </div>

                    <div class="col-md-4" id="bloque-tipo">
                        <label class="form-label" for="tipo_persona_id">Tipo de persona (si es nueva)</label>
                        <select id="tipo_persona_id" name="tipo_persona_id" class="form-select">
                            @foreach ($tipos as $t)
                                <option value="{{ $t->id }}" @selected(old('tipo_persona_id', $tipoInicial) == $t->id)>{{ $t->nombre }}</option>
                            @endforeach
                        </select>
                        <div class="form-text">Si está bautizado(a) y no tiene una función, pasa a BAUTIZADO.</div>
                    </div>

                    @if ($coincidencias->isNotEmpty())
                        <div class="form-text mt-3">Al actualizar, los datos de este registro reemplazan a los actuales; lo que esté vacío no borra nada. La red se agrega sin quitar las que ya tenga.</div>
                    @endif
                </div>
            </div>
        @endunless
    </form>

    @unless ($aprobado)
        <div class="d-flex flex-wrap gap-2 align-items-start">
            <button type="submit" form="form-aprobar" class="btn btn-primary"><i class="bx bx-check me-1"></i> Aprobar y pasar a Personas</button>
            @if ($registro->estado === 'PENDIENTE')
                <form method="POST" action="{{ route('censo.registros.rechazar', $registro) }}" class="d-flex flex-wrap gap-2 ms-md-auto">
                    @csrf
                    <input type="text" name="motivo_rechazo" maxlength="250" class="form-control w-auto" placeholder="Motivo (opcional)" aria-label="Motivo del rechazo">
                    <button type="submit" class="btn btn-outline-danger">Rechazar</button>
                </form>
            @endif
        </div>
    @endunless
@endsection
