@extends('layouts.app')

@section('title', \App\Models\CensoRegistro::NOMBRE)

@section('content')
    <h4 class="fw-bold mb-3"><span class="text-muted fw-light">Congregación /</span> {{ \App\Models\CensoRegistro::NOMBRE }}</h4>

    <div class="card mb-4">
        <div class="card-body">
            <label class="form-label" for="enlace-censo">Enlace público para compartir</label>
            <div class="input-group">
                <input type="text" id="enlace-censo" class="form-control" value="{{ route('censo.create') }}" readonly>
                <button type="button" class="btn btn-outline-primary" id="copiar-enlace"><i class="bx bx-copy me-1"></i><span>Copiar</span></button>
                <a href="{{ route('censo.create') }}" target="_blank" class="btn btn-outline-primary">Abrir</a>
            </div>
        </div>
    </div>

    @php($nombres = ['PENDIENTE' => 'Pendientes', 'APROBADO' => 'Aprobados', 'RECHAZADO' => 'Rechazados'])
    <ul class="nav nav-pills mb-3">
        @foreach ($estados as $e)
            <li class="nav-item">
                <a class="nav-link {{ $estado === $e ? 'active' : '' }}" href="{{ route('censo.registros.index', ['estado' => $e]) }}">
                    {{ $nombres[$e] }} ({{ $totales[$e] ?? 0 }})
                </a>
            </li>
        @endforeach
    </ul>

    <div class="card">
        <div class="card-header">
            <form method="GET" class="row g-2">
                <input type="hidden" name="estado" value="{{ $estado }}">
                <div class="col-md-5">
                    <input type="text" name="q" value="{{ $q }}" class="form-control" placeholder="Nombre o celular">
                </div>
                <div class="col-auto"><button class="btn btn-outline-primary">Buscar</button></div>
            </form>
        </div>
        <div class="table-responsive">
            <table class="table table-hover">
                <thead>
                    <tr>
                        <th>Nombre</th>
                        <th>Celular</th>
                        <th>Red</th>
                        <th>Distrito</th>
                        <th>Enviado</th>
                        @if ($estado !== 'PENDIENTE')<th>Revisado por</th>@endif
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($registros as $r)
                        <tr>
                            <td><strong>{{ $r->nombre_completo }}</strong></td>
                            <td>{{ $r->celular }}</td>
                            <td>{{ $r->ministerio?->nombre ?? '—' }}</td>
                            <td>{{ $r->distrito }}</td>
                            <td>{{ $r->created_at?->format('d/m/Y H:i') }}</td>
                            @if ($estado !== 'PENDIENTE')
                                <td>{{ $r->revisor?->username }}<br><small class="text-muted">{{ $r->fecha_revision?->format('d/m/Y H:i') }}</small></td>
                            @endif
                            <td class="text-end">
                                <a href="{{ route('censo.registros.show', $r) }}" class="btn btn-sm btn-outline-primary">{{ $estado === 'PENDIENTE' ? 'Verificar' : 'Ver' }}</a>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="text-center text-muted py-5">No hay registros {{ mb_strtolower($nombres[$estado]) }}.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($registros->hasPages())
            <div class="card-footer">{{ $registros->links() }}</div>
        @endif
    </div>
@endsection

@push('scripts')
<script>
    document.getElementById('copiar-enlace').addEventListener('click', function () {
        var campo = document.getElementById('enlace-censo');
        campo.select();
        // navigator.clipboard solo existe en https o localhost
        if (navigator.clipboard) navigator.clipboard.writeText(campo.value); else document.execCommand('copy');
        this.querySelector('span').textContent = 'Copiado';
    });
</script>
@endpush
