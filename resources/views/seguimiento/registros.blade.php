@extends('layouts.app')

@section('title', 'Registros de seguimiento')

@section('content')
    <h4 class="fw-bold mb-3"><span class="text-muted fw-light">Congregación /</span> Seguimiento</h4>

    @include('seguimiento.partials.pestanas', ['activa' => 'registros'])

    <div class="card mb-4">
        <div class="card-body py-3">
            <form method="GET" class="row g-2">
                <div class="col-md-3">
                    <div class="input-group input-group-merge">
                        <span class="input-group-text"><i class="bx bx-search"></i></span>
                        <input type="text" name="q" value="{{ $q }}" class="form-control" placeholder="Nombre del integrante">
                    </div>
                </div>
                <div class="col-md-3">
                    <select name="celula" class="form-select" onchange="this.form.submit()">
                        <option value="">Todas mis células</option>
                        @foreach ($celulas as $c)
                            <option value="{{ $c->id }}" @selected($celulaId == $c->id)>{{ $c->nombre }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2">
                    <select name="tipo" class="form-select" onchange="this.form.submit()">
                        <option value="">Todos los tipos</option>
                        @foreach ($tipos as $t)
                            <option value="{{ $t->id }}" @selected($tipoId == $t->id)>{{ $t->nombre }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2"><input type="date" name="desde" value="{{ $desde }}" class="form-control" title="Desde"></div>
                <div class="col-md-2"><input type="date" name="hasta" value="{{ $hasta }}" class="form-control" title="Hasta"></div>
                <div class="col-12 d-flex flex-wrap align-items-center gap-3">
                    <div class="form-check mb-0">
                        <input class="form-check-input" type="checkbox" name="oracion" value="1" id="f-oracion" @checked($conOracion) onchange="this.form.submit()">
                        <label class="form-check-label" for="f-oracion">Solo con petición de oración</label>
                    </div>
                    <button class="btn btn-outline-primary btn-sm">Filtrar</button>
                    @if ($q !== '' || $celulaId || $tipoId || $desde || $hasta || $conOracion)
                        <a href="{{ route('seguimiento.registros') }}" class="btn btn-outline-secondary btn-sm">Limpiar</a>
                    @endif
                    <small class="text-muted ms-auto">{{ $registros->total() }} registro(s)</small>
                </div>
            </form>
        </div>
    </div>

    @forelse ($registros as $s)
        @include('seguimiento.partials.registro', ['s' => $s, 'mostrarPersona' => true])
    @empty
        <div class="card">
            <div class="card-body text-center text-muted py-5">
                <i class="bx bx-message-square-dots bx-lg d-block mb-2"></i>
                No hay registros de seguimiento.
            </div>
        </div>
    @endforelse

    @if ($registros->hasPages())
        <div class="mt-3">{{ $registros->links() }}</div>
    @endif

    @include('seguimiento.partials.modal', ['tipos' => $tiposActivos])
@endsection
