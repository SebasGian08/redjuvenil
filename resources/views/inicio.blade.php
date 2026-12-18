@extends('layouts.app')

@section('title', 'Inicio')

@push('styles')
<style>
    .acceso-rapido { transition: transform .15s ease, box-shadow .15s ease; }
    .acceso-rapido:hover { transform: translateY(-3px); box-shadow: 0 .5rem 1.25rem rgba(105, 108, 255, .18); }
</style>
@endpush

@section('content')
    <div class="row">
        <div class="col-lg-8 mb-4">
            <div class="card">
                <div class="d-flex align-items-end row">
                    <div class="col-sm-7">
                        <div class="card-body">
                            <h5 class="card-title text-primary">¡Bienvenido a {{ config('app.name') }}! 🙏</h5>
                            <p class="mb-4">Sistema de gestión de personas, ministerios y células de la iglesia.</p>
                        </div>
                    </div>
                    <div class="col-sm-5 text-center text-sm-left">
                        <div class="card-body pb-0 px-0 px-md-4">
                            <img src="{{ asset('assets/img/illustrations/man-with-laptop-light.png') }}" height="140" alt="Bienvenido" />
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Cumpleaños --}}
        @php($cumpleHoy = $cumpleanos->where('dias_faltan', 0))
        <div class="col-lg-4 mb-4">
            <div class="card h-100">
                <div class="card-header d-flex justify-content-between align-items-center pb-2">
                    <h5 class="mb-0">🎂 Cumpleaños</h5>
                    <small class="text-muted">próximos 7 días</small>
                </div>
                <div class="card-body pt-2">
                    @if ($cumpleHoy->isNotEmpty())
                        <div class="alert alert-warning py-2 mb-3">
                            <strong>¡Hoy {{ $cumpleHoy->count() === 1 ? 'cumple años' : 'cumplen años' }}!</strong>
                            @foreach ($cumpleHoy as $c)
                                <div>{{ $c->nombre_completo }} <span class="text-muted">({{ $c->edad_cumple }} años)</span></div>
                            @endforeach
                        </div>
                    @endif
                    @php($siguientes = $cumpleanos->where('dias_faltan', '>', 0))
                    @forelse ($siguientes as $c)
                        <div class="d-flex justify-content-between align-items-center mb-2 small">
                            <span>{{ $c->nombre_completo }}</span>
                            <span class="text-muted text-nowrap ms-2">{{ $c->fecha_cumple->format('d/m') }} · {{ \App\Services\Cumpleanos::cuando($c->dias_faltan) }}</span>
                        </div>
                    @empty
                        @if ($cumpleHoy->isEmpty())
                            <p class="text-muted small mb-0">No hay cumpleaños esta semana.</p>
                        @endif
                    @endforelse
                </div>
            </div>
        </div>
    </div>

    {{-- Accesos rápidos --}}
    @php($accesos = collect([
        ['Personas', 'Registrar y buscar personas', 'bx-user-check', 'primary', 'personas.index', 'personas.ver'],
        ['Seguimiento', 'Llamadas, visitas y encuentros', 'bx-message-square-check', 'success', 'seguimiento.index', 'seguimientos.ver'],
        ['Células', 'Tutores, timoteos e integrantes', 'bx-group', 'info', 'celulas.index', 'celulas.ver'],
    ])->filter(fn ($a) => auth()->user()->can($a[5])))
    @if ($accesos->isNotEmpty())
        <h6 class="text-muted text-uppercase small fw-semibold mb-2">Accesos rápidos</h6>
        <div class="row g-3 mb-4">
            @foreach ($accesos as [$titulo, $texto, $icono, $color, $ruta])
                <div class="col-md-4">
                    <a href="{{ route($ruta) }}" class="card acceso-rapido h-100 text-body">
                        <div class="card-body d-flex align-items-center gap-3 py-3">
                            <div class="avatar avatar-lg flex-shrink-0">
                                <span class="avatar-initial rounded bg-label-{{ $color }}"><i class="bx {{ $icono }} bx-md"></i></span>
                            </div>
                            <div class="flex-grow-1">
                                <h5 class="mb-0">{{ $titulo }}</h5>
                                <small class="text-muted">{{ $texto }}</small>
                            </div>
                            <i class="bx bx-chevron-right fs-3 text-muted"></i>
                        </div>
                    </a>
                </div>
            @endforeach
        </div>
    @endif

    <div class="row">
        @foreach ([
            ['Personas', 'bx-user-check', 'primary', $totales['personas']],
            ['Ministerios', 'bx-book-heart', 'success', $totales['ministerios']],
            ['Células', 'bx-group', 'info', $totales['celulas']],
            ['Usuarios activos', 'bx-lock-alt', 'warning', $totales['usuarios']],
        ] as [$titulo, $icono, $color, $total])
            <div class="col-lg-3 col-md-6 col-6 mb-4">
                <div class="card">
                    <div class="card-body">
                        <div class="avatar flex-shrink-0 mb-3">
                            <span class="avatar-initial rounded bg-label-{{ $color }}"><i class="bx {{ $icono }}"></i></span>
                        </div>
                        <span class="fw-semibold d-block mb-1">{{ $titulo }}</span>
                        <h3 class="card-title mb-0">{{ $total }}</h3>
                    </div>
                </div>
            </div>
        @endforeach
    </div>
@endsection
