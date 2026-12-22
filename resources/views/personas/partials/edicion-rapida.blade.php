{{-- Edición rápida: clic en una celda del listado para cambiarla sin salir de la página --}}
<div id="aviso-rapido" class="aviso-rapido" role="status" aria-live="polite"></div>
<script>
(function () {
    var TOKEN = document.querySelector('meta[name="csrf-token"]').content;
    var OPCIONES = {
        tipo_persona_id: @json($tipos->where('estado', 1)->map(fn ($t) => [(string) $t->id, $t->nombre])->values()),
        bautizado: [['1', 'Sí'], ['0', 'No']],
        estado: [['1', 'Activo'], ['0', 'Inactivo']]
    };
    var HOY = @json(now()->toDateString());
    var aviso = document.getElementById('aviso-rapido'), reloj;

    function avisar(texto, error) {
        aviso.textContent = texto;
        aviso.className = 'aviso-rapido visible ' + (error ? 'bg-danger' : 'bg-success');
        clearTimeout(reloj);
        reloj = setTimeout(function () { aviso.classList.remove('visible'); }, error ? 6000 : 3000);
    }

    function crearControl(campo, valor) {
        var control;
        if (OPCIONES[campo]) {
            control = document.createElement('select');
            control.className = 'form-select form-select-sm';
            OPCIONES[campo].forEach(function (o) { control.add(new Option(o[1], o[0])); });
        } else {
            control = document.createElement('input');
            control.className = 'form-control form-control-sm';
            if (campo === 'fecha_nacimiento') { control.type = 'date'; control.max = HOY; }
            else { control.type = 'tel'; control.maxLength = 30; }
        }
        control.value = valor;
        return control;
    }

    function editar(celda) {
        if (celda.classList.contains('editando') || celda.classList.contains('guardando')) return;
        var campo = celda.dataset.campo, valor = celda.dataset.valor, original = celda.innerHTML;
        var control = crearControl(campo, valor), terminado = false;
        control.setAttribute('aria-label', celda.dataset.titulo);

        celda.classList.add('editando');
        celda.innerHTML = '';
        celda.appendChild(control);
        if (campo === 'fecha_nacimiento') {
            var ayuda = document.createElement('small');
            ayuda.className = 'text-muted';
            ayuda.textContent = 'Fecha de nacimiento';
            celda.appendChild(ayuda);
        }
        control.focus();
        if (control.tagName === 'SELECT' && control.showPicker) { try { control.showPicker(); } catch (e) {} }
        else if (control.type === 'tel') control.select();

        function cerrar(guardarCambio) {
            if (terminado) return;
            terminado = true;
            var nuevo = control.value.trim(), incompleta = control.validity && control.validity.badInput;
            celda.classList.remove('editando');
            celda.innerHTML = original;
            if (!guardarCambio) return;
            if (incompleta) { avisar('La fecha está incompleta. No se guardó.', true); return; }
            if (nuevo === valor) return;
            if (campo === 'bautizado' && nuevo === '0' && celda.dataset.fechaBautismo &&
                !confirm('Al quitar el bautizo se borrará la fecha de bautismo (' + celda.dataset.fechaBautismo + '). ¿Continuar?')) return;
            guardar(celda, campo, nuevo);
        }

        control.addEventListener('keydown', function (e) {
            e.stopPropagation();
            if (e.key === 'Escape') { cerrar(false); celda.focus(); }
            if (e.key === 'Enter') { e.preventDefault(); cerrar(true); celda.focus(); }
        });
        control.addEventListener('blur', function () { cerrar(true); });
        if (control.tagName === 'SELECT') control.addEventListener('change', function () { cerrar(true); });
    }

    function guardar(celda, campo, valor) {
        var fila = celda.closest('tr');
        celda.classList.add('guardando');
        fetch(fila.dataset.urlRapida, {
            method: 'PATCH',
            headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': TOKEN },
            body: JSON.stringify({ campo: campo, valor: valor === '' ? null : valor })
        }).then(function (r) {
            return r.json().catch(function () { return {}; }).then(function (j) {
                if (r.status === 419 || r.status === 401) throw new Error('Tu sesión venció. Recarga la página e ingresa de nuevo.');
                if (r.status === 403) throw new Error('No tienes permiso para editar personas.');
                if (!r.ok) throw new Error(j.errors ? Object.values(j.errors).flat().join(' ') : 'No se pudo guardar. Intenta de nuevo.');
                return j;
            });
        }).then(function (j) {
            // Un cambio puede afectar a otra celda (bautizado <-> tipo): se refrescan todas
            fila.querySelectorAll('.celda-editable').forEach(function (c) {
                var nuevo = j.celdas[c.dataset.campo];
                c.dataset.valor = nuevo.valor;
                if (c.dataset.campo === 'bautizado') c.dataset.fechaBautismo = j.fecha_bautismo;
                if (!c.classList.contains('editando')) c.innerHTML = nuevo.html;
            });
            avisar(j.mensaje);
        }).catch(function (e) {
            avisar(e instanceof TypeError ? 'Sin conexión. No se guardó el cambio.' : e.message, true);
        }).finally(function () { celda.classList.remove('guardando'); });
    }

    document.querySelectorAll('.celda-editable').forEach(function (celda) {
        celda.addEventListener('click', function () { editar(celda); });
        celda.addEventListener('keydown', function (e) {
            if (e.target === celda && (e.key === 'Enter' || e.key === ' ')) { e.preventDefault(); editar(celda); }
        });
    });
})();
</script>
