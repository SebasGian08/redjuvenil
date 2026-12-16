@php($usuarioActual = auth()->user()->loadMissing('persona', 'roles'))
{{-- Barra superior --}}
<style>
    .notif-cumple { border-left: 3px solid transparent; }
    .notif-cumple.es-hoy { background: rgba(105, 108, 255, .07); border-left-color: #696cff; }
    .notif-icono { width: 42px; height: 42px; border-radius: 50%; display: flex; align-items: center; justify-content: center;
        font-size: 1.35rem; background: #f0f1f4; color: #8592a3; }
    .notif-icono.hoy { background: linear-gradient(135deg, #ff9f43, #ff6b6b); color: #fff; box-shadow: 0 3px 8px rgba(255, 107, 107, .35); }
</style>
<nav class="layout-navbar container-xxl navbar navbar-expand-xl navbar-detached align-items-center bg-navbar-theme" id="layout-navbar">
    <div class="layout-menu-toggle navbar-nav align-items-xl-center me-3 me-xl-0 d-xl-none">
        <a class="nav-item nav-link px-0 me-xl-4" href="javascript:void(0)">
            <i class="bx bx-menu bx-sm"></i>
        </a>
    </div>

    <div class="navbar-nav-right d-flex align-items-center" id="navbar-collapse">
        <div class="navbar-nav align-items-center">
            <div class="nav-item d-flex align-items-center">
                <i class="bx bx-search fs-4 lh-0"></i>
                <input type="text" class="form-control border-0 shadow-none" placeholder="Buscar..." aria-label="Buscar..." />
            </div>
        </div>

        <ul class="navbar-nav flex-row align-items-center ms-auto">
            {{-- Notificaciones: cumpleaños --}}
            @php($cumpleHoy = $cumpleanos->where('dias_faltan', 0))
            <li class="nav-item dropdown me-3 me-xl-2">
                <a class="nav-link dropdown-toggle hide-arrow position-relative" href="javascript:void(0);" data-bs-toggle="dropdown"
                   data-bs-auto-close="outside" title="Notificaciones">
                    <i class="bx bx-bell bx-sm {{ $cumpleHoy->isNotEmpty() ? 'bx-tada' : '' }}"></i>
                    @if ($cumpleHoy->isNotEmpty())
                        <span class="badge rounded-pill bg-danger position-absolute top-0 start-100 translate-middle" style="font-size:.65rem;">
                            {{ $cumpleHoy->count() }}
                        </span>
                    @endif
                </a>
                <div class="dropdown-menu dropdown-menu-end p-0" style="width: 340px; max-width: 92vw;">
                    <div class="d-flex justify-content-between align-items-center px-3 py-2 border-bottom">
                        <h6 class="mb-0">Notificaciones</h6>
                        @if ($cumpleHoy->isNotEmpty())
                            <span class="badge bg-label-primary">{{ $cumpleHoy->count() }} hoy</span>
                        @endif
                    </div>
                    <div style="max-height: 360px; overflow-y: auto;">
                        @forelse ($cumpleanos as $c)
                            @php($esHoy = $c->dias_faltan === 0)
                            <div class="notif-cumple d-flex align-items-center px-3 py-3 border-bottom {{ $esHoy ? 'es-hoy' : '' }}">
                                <div class="notif-icono flex-shrink-0 me-3 {{ $esHoy ? 'hoy' : '' }}">
                                    <i class="bx {{ $esHoy ? 'bx-cake' : 'bx-calendar-event' }}"></i>
                                </div>
                                <div class="flex-grow-1 small lh-sm">
                                    <div class="fw-semibold text-heading mb-1">{{ $c->nombre_completo }}</div>
                                    <div class="text-body">
                                        @if ($esHoy)
                                            ¡Hoy cumple <strong>{{ $c->edad_cumple }}</strong> años! 🎉
                                        @else
                                            Cumple {{ $c->edad_cumple }} el {{ $c->fecha_cumple->translatedFormat('l j \d\e F') }}
                                        @endif
                                    </div>
                                    @if ($c->ministeriosActivos->isNotEmpty())
                                        <div class="mt-1">
                                            @foreach ($c->ministeriosActivos as $m)
                                                <span class="badge bg-label-primary">{{ $m->codigo ?: $m->nombre }}</span>
                                            @endforeach
                                        </div>
                                    @endif
                                </div>
                                <span class="badge rounded-pill {{ $esHoy ? 'bg-primary' : 'bg-label-secondary' }} ms-2">{{ \App\Services\Cumpleanos::cuando($c->dias_faltan) }}</span>
                            </div>
                        @empty
                            <div class="text-center text-muted small py-4">
                                <i class="bx bx-bell-off d-block fs-3 mb-1"></i>
                                No hay cumpleaños en los próximos 7 días.
                            </div>
                        @endforelse
                    </div>
                    @if ($cumpleanos->isNotEmpty())
                        <div class="px-3 py-2 text-center small text-muted">Cumpleaños de hoy y los próximos 7 días</div>
                    @endif
                </div>
            </li>

            <li class="nav-item navbar-dropdown dropdown-user dropdown">
                <a class="nav-link dropdown-toggle hide-arrow" href="javascript:void(0);" data-bs-toggle="dropdown">
                    <div class="avatar avatar-online">
                        <span class="avatar-initial rounded-circle bg-label-primary fw-semibold">{{ $usuarioActual->iniciales }}</span>
                    </div>
                </a>
                <ul class="dropdown-menu dropdown-menu-end">
                    <li>
                        <a class="dropdown-item" href="{{ route('perfil.edit') }}">
                            <div class="d-flex">
                                <div class="flex-shrink-0 me-3">
                                    <div class="avatar avatar-online">
                                        <span class="avatar-initial rounded-circle bg-label-primary fw-semibold">{{ $usuarioActual->iniciales }}</span>
                                    </div>
                                </div>
                                <div class="flex-grow-1">
                                    <span class="fw-semibold d-block">{{ $usuarioActual->nombre_mostrar }}</span>
                                    <small class="text-muted">{{ $usuarioActual->username }} · {{ ucfirst(strtolower($usuarioActual->roles->pluck('nombre')->first() ?? 'Sin rol')) }}</small>
                                </div>
                            </div>
                        </a>
                    </li>
                    <li><div class="dropdown-divider"></div></li>
                    <li>
                        <a class="dropdown-item" href="{{ route('perfil.edit') }}">
                            <i class="bx bx-user me-2"></i><span class="align-middle">Mi perfil</span>
                        </a>
                    </li>
                    <li><div class="dropdown-divider"></div></li>
                    <li>
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button type="submit" class="dropdown-item">
                                <i class="bx bx-power-off me-2"></i><span class="align-middle">Cerrar sesión</span>
                            </button>
                        </form>
                    </li>
                </ul>
            </li>
        </ul>
    </div>
</nav>
