@extends('layouts.app')

@section('title', 'Historial de movimientos')

@php($esResponsables = $vista === 'responsables')

@section('content')
    <h4 class="fw-bold mb-3"><span class="text-muted fw-light">Congregación / Células /</span> Historial de movimientos</h4>

    <ul class="nav nav-pills mb-3">
        <li class="nav-item">
            <a class="nav-link {{ $esResponsables ? '' : 'active' }}" href="{{ route('celulas.historial') }}">
                <i class="bx bx-transfer me-1"></i> Integrantes
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link {{ $esResponsables ? 'active' : '' }}" href="{{ route('celulas.historial', ['vista' => 'responsables']) }}">
                <i class="bx bx-crown me-1"></i> Tutores y timoneos anteriores
            </a>
        </li>
    </ul>

    <div class="card">
        <div class="card-header">
            <form method="GET" class="row g-2">
                <input type="hidden" name="vista" value="{{ $vista }}">
                <div class="col-md-3">
                    <div class="input-group input-group-merge">
                        <span class="input-group-text"><i class="bx bx-search"></i></span>
                        <input type="text" name="q" value="{{ $q }}" class="form-control" placeholder="Nombre de la persona">
                    </div>
                </div>
                <div class="col-md-2">
                    @if ($esResponsables)
                        <select name="cargo" class="form-select">
                            <option value="">Todos los cargos</option>
                            @foreach (\App\Models\Celula::CARGOS as $clave => [$singular])
                                <option value="{{ $clave }}" @selected($cargo === $clave)>{{ $singular }}</option>
                            @endforeach
                        </select>
                    @else
                        <select name="accion" class="form-select">
                            <option value="">Todos los movimientos</option>
                            @foreach (\App\Models\CelulaHistorial::ACCIONES as $clave => [$etiqueta])
                                <option value="{{ $clave }}" @selected($accion === $clave)>{{ $etiqueta }}</option>
                            @endforeach
                        </select>
                    @endif
                </div>
                <div class="col-md-3">
                    <select name="celula" class="form-select">
                        <option value="">Todas las células</option>
                        @foreach ($celulas as $c)
                            <option value="{{ $c->id }}" @selected($celulaId == $c->id)>{{ $c->codigo }} — {{ $c->nombre }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2">
                    <input type="date" name="desde" value="{{ $desde }}" class="form-control" title="{{ $esResponsables ? 'Salió del cargo desde' : 'Desde' }}">
                </div>
                <div class="col-md-2">
                    <input type="date" name="hasta" value="{{ $hasta }}" class="form-control" title="{{ $esResponsables ? 'Salió del cargo hasta' : 'Hasta' }}">
                </div>
                <div class="col-12">
                    <button class="btn btn-outline-primary">Filtrar</button>
                    @if ($q !== '' || $accion !== '' || $cargo !== '' || $celulaId || $desde || $hasta)
                        <a href="{{ route('celulas.historial', $esResponsables ? ['vista' => 'responsables'] : []) }}" class="btn btn-outline-secondary">Limpiar</a>
                    @endif
                </div>
            </form>
        </div>

        <div class="table-responsive text-nowrap">
            <table class="table table-hover">
                @if ($esResponsables)
                    <thead>
                        <tr>
                            <th>Célula</th>
                            <th>Cargo</th>
                            <th>Persona</th>
                            <th>Desde</th>
                            <th>Hasta</th>
                            <th>Motivo</th>
                            <th>Registró</th>
                        </tr>
                    </thead>
                    <tbody class="table-border-bottom-0">
                        @forelse ($registros as $h)
                            <tr>
                                <td>
                                    @if ($h->celula && ! $h->celula->trashed())
                                        <a href="{{ route('celulas.show', $h->celula_id) }}">{{ $h->celula->nombre }}</a>
                                    @else
                                        {{ $h->celula?->nombre }}
                                    @endif
                                </td>
                                <td><span class="badge bg-label-{{ ['SUPERVISOR' => 'warning', 'LIDER' => 'primary', 'TIMONEO' => 'info'][$h->cargo] ?? 'secondary' }}">{{ \App\Models\Celula::CARGOS[$h->cargo][0] ?? $h->cargo }}</span></td>
                                <td><strong>{{ $h->persona?->nombre_completo }}</strong></td>
                                <td>{{ $h->fecha_inicio?->format('d/m/Y') }}</td>
                                <td>{{ $h->fecha_fin?->format('d/m/Y') }}</td>
                                <td class="small text-wrap">{{ $h->motivo }}</td>
                                <td class="small">
                                    {{ $h->usuario?->username }}
                                    <span class="d-block text-muted">{{ $h->created_at?->format('d/m/Y H:i') }}</span>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="text-center text-muted py-4">No hay tutores ni timoneos anteriores registrados.</td>
                            </tr>
                        @endforelse
                    </tbody>
                @else
                    <thead>
                        <tr>
                            <th>Fecha</th>
                            <th>Persona</th>
                            <th>Movimiento</th>
                            <th>De</th>
                            <th>A</th>
                            <th>Motivo</th>
                            <th>Registró</th>
                        </tr>
                    </thead>
                    <tbody class="table-border-bottom-0">
                        @forelse ($registros as $h)
                            @php([$etiqueta, $color] = \App\Models\CelulaHistorial::ACCIONES[$h->tipo_accion])
                            <tr>
                                <td>{{ $h->fecha_movimiento->format('d/m/Y') }}</td>
                                <td><strong>{{ $h->persona?->nombre_completo }}</strong></td>
                                <td><span class="badge bg-label-{{ $color }}">{{ $etiqueta }}</span></td>
                                @foreach ([$h->celulaAnterior, $h->celulaNueva] as $c)
                                    <td>
                                        @if ($c && ! $c->trashed())
                                            <a href="{{ route('celulas.show', $c->id) }}">{{ $c->nombre }}</a>
                                        @elseif ($c)
                                            {{ $c->nombre }}
                                        @else
                                            <span class="text-muted">—</span>
                                        @endif
                                    </td>
                                @endforeach
                                <td class="small text-wrap">{{ $h->motivo }}</td>
                                <td class="small">
                                    {{ $h->usuario?->username }}
                                    <span class="d-block text-muted">{{ $h->created_at?->format('d/m/Y H:i') }}</span>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="text-center text-muted py-4">No hay movimientos registrados.</td>
                            </tr>
                        @endforelse
                    </tbody>
                @endif
            </table>
        </div>

        <div class="card-footer d-flex flex-wrap justify-content-between align-items-center gap-2">
            <small class="text-muted">{{ $registros->total() }} registro(s)</small>
            @if ($registros->hasPages())
                {{ $registros->links() }}
            @endif
        </div>
    </div>
@endsection
