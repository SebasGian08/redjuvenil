{{-- Contenido de una celda del listado. La usan el listado y la respuesta de la edición rápida. --}}
@switch($campo)
    @case('tipo_persona_id')
        <span class="badge bg-label-secondary">{{ $p->tipo?->nombre }}</span>
        @break
    @case('fecha_nacimiento')
        {{ $p->edad ?? '—' }}
        @break
    @case('celular')
        {{ $p->celular ?: ($p->telefono ?: '—') }}
        @break
    @case('bautizado')
        @if ($p->bautizado)
            <span class="badge bg-label-primary">Sí</span>
            <small class="d-block text-muted">{{ $p->fecha_bautismo?->format('d/m/Y') }}</small>
        @else
            <span class="text-muted">No</span>
        @endif
        @break
    @case('estado')
        <span class="badge bg-label-{{ $p->estado ? 'success' : 'secondary' }}">{{ $p->estado ? 'Activo' : 'Inactivo' }}</span>
        @break
@endswitch
