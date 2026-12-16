{{-- Un registro de seguimiento (tarjeta). Requiere $s; opcional $mostrarPersona --}}
@php($puedeModificar = auth()->user()->veTodoElSeguimiento() || $s->usuario_registro_id === auth()->id())
<div class="card mb-3 shadow-none border">
    <div class="card-body py-3">
        <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-2">
            <div class="d-flex flex-wrap align-items-center gap-2">
                <span class="badge bg-primary">{{ $s->tipo?->nombre }}</span>
                <strong>{{ $s->fecha_contacto->translatedFormat('l j \d\e F \d\e Y') }}</strong>
                @if ($mostrarPersona ?? false)
                    <span class="text-muted">·</span>
                    <a href="{{ route('seguimiento.persona', [$s->celula_id, $s->persona_id]) }}" class="fw-semibold">{{ $s->persona?->nombre_completo }}</a>
                    <span class="badge bg-label-secondary">{{ $s->celula?->nombre }}</span>
                @endif
            </div>
            @if ($puedeModificar)
                <div class="d-flex gap-1">
                    @can('seguimientos.editar')
                        <button type="button" class="btn btn-sm btn-icon btn-outline-primary" title="Editar"
                                data-bs-toggle="modal" data-bs-target="#modalSeguimiento"
                                data-action="{{ route('seguimiento.update', $s) }}" data-nombre="{{ $s->persona?->nombre_completo }}"
                                data-tipo="{{ $s->tipo_contacto_id }}" data-tipo-nombre="{{ $s->tipo?->nombre }}"
                                data-fecha="{{ $s->fecha_contacto->toDateString() }}"
                                data-detalle="{{ $s->detalle }}" data-oracion="{{ $s->oracion }}">
                            <i class="bx bx-edit-alt"></i>
                        </button>
                    @endcan
                    @can('seguimientos.eliminar')
                        <form method="POST" action="{{ route('seguimiento.destroy', $s) }}" onsubmit="return confirm('¿Eliminar este seguimiento?');">
                            @csrf
                            @method('DELETE')
                            <button class="btn btn-sm btn-icon btn-outline-danger" title="Eliminar"><i class="bx bx-trash"></i></button>
                        </form>
                    @endcan
                </div>
            @endif
        </div>

        <p class="mb-2" style="white-space: pre-line;">{{ $s->detalle }}</p>

        @if ($s->oracion)
            <div class="alert alert-primary py-2 mb-2" style="white-space: pre-line;"><strong><i class="bx bxs-hand me-1"></i>Oración:</strong> {{ $s->oracion }}</div>
        @endif

        <small class="text-muted">
            Por {{ $s->responsable?->nombre_completo ?? $s->usuario?->username ?? '—' }}
            · registrado el {{ $s->created_at?->format('d/m/Y H:i') }}
        </small>
    </div>
</div>
