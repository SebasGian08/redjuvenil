/**
 * Select con buscador (sin librerías).
 *
 * Uso: <select data-buscador data-placeholder="Buscar persona..."> ... </select>
 * El <select> original sigue en el formulario (se envía igual y mantiene "required");
 * solo se oculta y se muestra en su lugar una caja con buscador.
 * Al cambiar la selección dispara "change" sobre el <select> original.
 */
(function () {
    function normalizar(t) {
        return (t || '').toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '');
    }

    function crear(select) {
        if (select.dataset.buscadorListo) return;
        select.dataset.buscadorListo = '1';

        var placeholder = select.dataset.placeholder || 'Seleccionar...';
        var caja = document.createElement('div');
        caja.className = 'sel-buscador';
        caja.innerHTML =
            '<button type="button" class="form-select sel-buscador-boton text-start"></button>' +
            '<div class="sel-buscador-panel">' +
            '  <div class="p-2 border-bottom"><input type="text" class="form-control form-control-sm" autocomplete="off"></div>' +
            '  <ul class="sel-buscador-lista list-unstyled mb-0"></ul>' +
            '</div>';
        select.parentNode.insertBefore(caja, select);
        select.classList.add('sel-buscador-original');
        select.tabIndex = -1;

        var boton = caja.querySelector('.sel-buscador-boton');
        var panel = caja.querySelector('.sel-buscador-panel');
        var buscar = panel.querySelector('input');
        var lista = panel.querySelector('ul');
        var activo = -1;
        buscar.placeholder = 'Escribe para buscar...';

        function opciones() {
            return Array.from(select.options).filter(function (o) { return o.value !== '' && !o.disabled; });
        }

        function pintarBoton() {
            var o = select.selectedOptions[0];
            var vacio = !o || o.value === '';
            boton.textContent = vacio ? placeholder : o.text.trim();
            boton.classList.toggle('text-muted', vacio);
            caja.classList.toggle('is-invalid', false);
        }

        function visibles() {
            return Array.from(lista.querySelectorAll('li[data-valor]'));
        }

        function marcar(i) {
            var items = visibles();
            items.forEach(function (li) { li.classList.remove('activo'); });
            if (!items.length) { activo = -1; return; }
            activo = Math.max(0, Math.min(i, items.length - 1));
            items[activo].classList.add('activo');
            items[activo].scrollIntoView({ block: 'nearest' });
        }

        function pintarLista() {
            var t = normalizar(buscar.value.trim());
            lista.innerHTML = '';
            opciones().forEach(function (o) {
                if (t && normalizar(o.text).indexOf(t) === -1) return;
                var li = document.createElement('li');
                li.dataset.valor = o.value;
                li.textContent = o.text.trim();
                if (o.value === select.value) li.classList.add('elegido');
                lista.appendChild(li);
            });
            if (!lista.children.length) {
                var vacio = document.createElement('li');
                vacio.className = 'sin-resultados';
                vacio.textContent = 'Sin resultados';
                lista.appendChild(vacio);
            }
            marcar(0);
        }

        function abrir() {
            caja.classList.add('abierto');
            buscar.value = '';
            pintarLista();
            setTimeout(function () { buscar.focus(); }, 0);
        }

        function cerrar() {
            caja.classList.remove('abierto');
        }

        function elegir(valor) {
            select.value = valor;
            select.dispatchEvent(new Event('change', { bubbles: true }));
            pintarBoton();
            cerrar();
            boton.focus();
        }

        boton.addEventListener('click', function () {
            caja.classList.contains('abierto') ? cerrar() : abrir();
        });
        boton.addEventListener('keydown', function (e) {
            if (e.key === 'ArrowDown' || e.key === 'Enter' || e.key === ' ') { e.preventDefault(); abrir(); }
        });
        buscar.addEventListener('input', pintarLista);
        buscar.addEventListener('keydown', function (e) {
            if (e.key === 'ArrowDown') { e.preventDefault(); marcar(activo + 1); }
            else if (e.key === 'ArrowUp') { e.preventDefault(); marcar(activo - 1); }
            else if (e.key === 'Enter') {
                e.preventDefault();
                var item = visibles()[activo];
                if (item) elegir(item.dataset.valor);
            } else if (e.key === 'Escape') { e.preventDefault(); e.stopPropagation(); cerrar(); boton.focus(); }
            else if (e.key === 'Tab') { cerrar(); }
        });
        lista.addEventListener('mousedown', function (e) {
            var li = e.target.closest('li[data-valor]');
            if (li) { e.preventDefault(); elegir(li.dataset.valor); }
        });
        document.addEventListener('mousedown', function (e) {
            if (!caja.contains(e.target)) cerrar();
        });

        // Campo obligatorio sin elegir: marcarlo y abrir el buscador.
        select.addEventListener('invalid', function (e) {
            e.preventDefault();
            caja.classList.add('is-invalid');
            abrir();
        });

        // Si el código cambia el valor del select (por ejemplo al limpiar el formulario).
        select.addEventListener('change', pintarBoton);
        if (select.form) select.form.addEventListener('reset', function () { setTimeout(pintarBoton, 0); });

        pintarBoton();
    }

    function iniciar(raiz) {
        (raiz || document).querySelectorAll('select[data-buscador]').forEach(crear);
    }

    window.SelectBuscador = { iniciar: iniciar };
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', function () { iniciar(); });
    else iniciar();
})();
