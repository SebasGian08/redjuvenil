<ul class="nav nav-pills mb-3">
    <li class="nav-item">
        <a class="nav-link {{ $activa === 'integrantes' ? 'active' : '' }}" href="{{ route('seguimiento.index', request()->only('celula')) }}">
            <i class="bx bx-group me-1"></i> Mis integrantes
        </a>
    </li>
    <li class="nav-item">
        <a class="nav-link {{ $activa === 'registros' ? 'active' : '' }}" href="{{ route('seguimiento.registros', request()->only('celula')) }}">
            <i class="bx bx-list-ul me-1"></i> Registros
        </a>
    </li>
</ul>
