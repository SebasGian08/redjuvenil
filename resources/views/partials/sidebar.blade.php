{{-- Menú lateral --}}
<aside id="layout-menu" class="layout-menu menu-vertical menu bg-menu-theme">
    <div class="app-brand demo">
        <a href="{{ route('inicio') }}" class="app-brand-link">
            <img src="{{ asset('assets/img/logo/logorj-menu.png') }}" alt="Red Juvenil San Felipe" class="logo-full" style="height: 52px; width: auto; max-width: 190px;">
            <img src="{{ asset('assets/img/logo/favicon-rj.png') }}" alt="RJ" class="logo-mini">
        </a>

        {{-- Contraer / expandir el menú (solo PC y laptop) --}}
        <button type="button" class="btn btn-menu-mini ms-auto d-none d-xl-block" title="Contraer o expandir el menú" aria-label="Contraer o expandir el menú">
            <i class="bx bx-menu fs-4"></i>
        </button>

        <a href="javascript:void(0);" class="layout-menu-toggle menu-link text-large ms-auto d-block d-xl-none">
            <i class="bx bx-chevron-left bx-sm align-middle"></i>
        </a>
    </div>

    <div class="menu-inner-shadow"></div>

    <ul class="menu-inner py-1">
        <li class="menu-item {{ request()->routeIs('inicio') ? 'active' : '' }}">
            <a href="{{ route('inicio') }}" class="menu-link">
                <i class="menu-icon tf-icons bx bx-home-circle"></i>
                <div>Inicio</div>
            </a>
        </li>

        <li class="menu-header small text-uppercase"><span class="menu-header-text">Congregación</span></li>

        @can('personas.ver')
            <li class="menu-item {{ request()->routeIs('personas.*') ? 'active' : '' }}">
                <a href="{{ route('personas.index') }}" class="menu-link">
                    <i class="menu-icon tf-icons bx bx-user-check"></i>
                    <div>Personas</div>
                </a>
            </li>
        @endcan

        @can('personas.crear')
            <li class="menu-item {{ request()->routeIs('censo.registros.*') ? 'active' : '' }}">
                <a href="{{ route('censo.registros.index') }}" class="menu-link">
                    <i class="menu-icon tf-icons bx bx-clipboard"></i>
                    <div>{{ \App\Models\CensoRegistro::NOMBRE }}</div>
                </a>
            </li>
        @endcan

        @can('celulas.ver')
            <li class="menu-item {{ request()->routeIs('celulas.*') ? 'active open' : '' }}">
                <a href="javascript:void(0);" class="menu-link menu-toggle">
                    <i class="menu-icon tf-icons bx bx-group"></i>
                    <div>Células</div>
                </a>
                <ul class="menu-sub">
                    <li class="menu-item {{ request()->routeIs('celulas.*') && ! request()->routeIs('celulas.historial') ? 'active' : '' }}">
                        <a href="{{ route('celulas.index') }}" class="menu-link"><div>Células, tutores e integrantes</div></a>
                    </li>
                    <li class="menu-item {{ request()->routeIs('celulas.historial') ? 'active' : '' }}">
                        <a href="{{ route('celulas.historial') }}" class="menu-link"><div>Historial de movimientos</div></a>
                    </li>
                </ul>
            </li>
        @endcan

        @can('seguimientos.ver')
            <li class="menu-item {{ request()->routeIs('seguimiento.*') ? 'active' : '' }}">
                <a href="{{ route('seguimiento.index') }}" class="menu-link">
                    <i class="menu-icon tf-icons bx bx-message-square-check"></i>
                    <div>Seguimiento</div>
                </a>
            </li>
        @endcan

        @canany(['ministerios.ver', 'tipos_persona.ver', 'tipos_contacto.ver'])
            <li class="menu-header small text-uppercase"><span class="menu-header-text">Configuración</span></li>

            @php($enConfig = request()->routeIs('ministerios.*', 'tipos-persona.*', 'tipos-contacto.*'))
            <li class="menu-item {{ $enConfig ? 'active open' : '' }}">
                <a href="javascript:void(0);" class="menu-link menu-toggle">
                    <i class="menu-icon tf-icons bx bx-cog"></i>
                    <div>Mantenimientos</div>
                </a>
                <ul class="menu-sub">
                    @can('ministerios.ver')
                        <li class="menu-item {{ request()->routeIs('ministerios.*') ? 'active' : '' }}">
                            <a href="{{ route('ministerios.index') }}" class="menu-link"><div>Ministerios</div></a>
                        </li>
                    @endcan
                    @can('tipos_persona.ver')
                        <li class="menu-item {{ request()->routeIs('tipos-persona.*') ? 'active' : '' }}">
                            <a href="{{ route('tipos-persona.index') }}" class="menu-link"><div>Tipos de persona</div></a>
                        </li>
                    @endcan
                    @can('tipos_contacto.ver')
                        <li class="menu-item {{ request()->routeIs('tipos-contacto.*') ? 'active' : '' }}">
                            <a href="{{ route('tipos-contacto.index') }}" class="menu-link"><div>Tipos de contacto</div></a>
                        </li>
                    @endcan
                </ul>
            </li>
        @endcanany

        @canany(['usuarios.ver', 'roles.ver', 'permisos.ver'])
            <li class="menu-header small text-uppercase"><span class="menu-header-text">Seguridad</span></li>

            @php($enSeguridad = request()->routeIs('usuarios.*', 'roles.*', 'permisos.*'))
            <li class="menu-item {{ $enSeguridad ? 'active open' : '' }}">
                <a href="javascript:void(0);" class="menu-link menu-toggle">
                    <i class="menu-icon tf-icons bx bx-lock-alt"></i>
                    <div>Accesos</div>
                </a>
                <ul class="menu-sub">
                    @can('usuarios.ver')
                        <li class="menu-item {{ request()->routeIs('usuarios.*') ? 'active' : '' }}">
                            <a href="{{ route('usuarios.index') }}" class="menu-link"><div>Usuarios</div></a>
                        </li>
                    @endcan
                    @can('roles.ver')
                        <li class="menu-item {{ request()->routeIs('roles.*') ? 'active' : '' }}">
                            <a href="{{ route('roles.index') }}" class="menu-link"><div>Roles</div></a>
                        </li>
                    @endcan
                    @can('permisos.ver')
                        <li class="menu-item {{ request()->routeIs('permisos.*') ? 'active' : '' }}">
                            <a href="{{ route('permisos.index') }}" class="menu-link"><div>Permisos</div></a>
                        </li>
                    @endcan
                </ul>
            </li>
        @endcanany
    </ul>
</aside>
