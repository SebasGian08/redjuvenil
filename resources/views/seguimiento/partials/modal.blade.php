{{--
    Modal para registrar o editar un seguimiento.
    Se abre con botones que tienen data-bs-target="#modalSeguimiento" y:
      Registrar: data-celula, data-persona, data-nombre
      Editar:    data-action (url update), data-nombre, data-tipo, data-fecha, data-detalle, data-oracion
--}}
@php($hoy = now()->toDateString())
<div class="modal fade" id="modalSeguimiento" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <form method="POST" action="{{ route('seguimiento.store') }}" class="modal-content" id="formSeguimiento"
              data-url-registrar="{{ route('seguimiento.store') }}">
            @csrf
            <input type="hidden" name="_method" value="POST">
            <input type="hidden" name="celula_id">
            <input type="hidden" name="persona_id">
            <div class="modal-header">
                <div>
                    <h5 class="modal-title" data-campo="titulo">Registrar seguimiento</h5>
                    <small class="text-muted" data-campo="nombre"></small>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Tipo de contacto <span class="text-danger">*</span></label>
                        <select name="tipo_contacto_id" class="form-select" required>
                            <option value="">— Seleccionar —</option>
                            @foreach ($tipos as $t)
                                <option value="{{ $t->id }}">{{ $t->nombre }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Fecha de contacto <span class="text-danger">*</span></label>
                        <input type="date" name="fecha_contacto" class="form-control" value="{{ $hoy }}" max="{{ $hoy }}" required>
                    </div>
                </div>
                <div class="mb-3">
                    <label class="form-label">Detalle <span class="text-danger">*</span></label>
                    <textarea name="detalle" class="form-control" rows="4" maxlength="5000" required
                              placeholder="¿Cómo está? ¿De qué conversaron? ¿Qué necesita?"></textarea>
                </div>
                <div class="mb-0">
                    <label class="form-label"><i class="bx bxs-hand me-1 text-primary"></i>Petición de oración</label>
                    <textarea name="oracion" class="form-control" rows="3" maxlength="2000"
                              placeholder="Opcional: motivos por los que pidió oración"></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancelar</button>
                <button type="submit" class="btn btn-primary"><i class="bx bx-save me-1"></i> Guardar</button>
            </div>
        </form>
    </div>
</div>

@push('scripts')
<script>
(function () {
    var modal = document.getElementById('modalSeguimiento');
    var form = document.getElementById('formSeguimiento');
    modal.addEventListener('show.bs.modal', function (e) {
        var b = e.relatedTarget; if (!b) return;
        var d = b.dataset, editar = !!d.action;
        form.action = editar ? d.action : form.dataset.urlRegistrar;
        form.querySelector('[name="_method"]').value = editar ? 'PUT' : 'POST';
        form.celula_id.value = d.celula || '';
        form.persona_id.value = d.persona || '';
        form.celula_id.disabled = form.persona_id.disabled = editar;
        var sel = form.tipo_contacto_id;
        if (d.tipo && !sel.querySelector('option[value="' + d.tipo + '"]')) {
            sel.add(new Option((d.tipoNombre || 'Tipo') + ' (inactivo)', d.tipo));
        }
        sel.value = d.tipo || '';
        form.fecha_contacto.value = d.fecha || @json($hoy);
        form.detalle.value = d.detalle || '';
        form.oracion.value = d.oracion || '';
        modal.querySelector('[data-campo="titulo"]').textContent = editar ? 'Editar seguimiento' : 'Registrar seguimiento';
        modal.querySelector('[data-campo="nombre"]').textContent = d.nombre || '';
    });
})();
</script>
@endpush
