{{-- Modal: exportar personas a Excel con filtros y columnas a elección --}}
@php($colsExport = \App\Services\ExportadorPersonas::COLUMNAS)
<div class="modal fade" id="modalExportar" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-scrollable">
        <form id="form-exportar" class="modal-content" novalidate>
            <div class="modal-header">
                <h5 class="modal-title"><i class="bx bx-download me-1"></i> Exportar personas a Excel</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="alert alert-danger small d-none" id="exp-error"></div>

                {{-- Filtros --}}
                <h6 class="text-muted text-uppercase small fw-semibold mb-2">¿A quiénes incluir?</h6>
                <div class="row g-3 mb-2">
                    <div class="col-md-6">
                        <label class="form-label">Nombre, celular o correo</label>
                        <input type="text" name="q" class="form-control" value="{{ $q }}" placeholder="Todos">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Ministerio</label>
                        <select name="ministerio" class="form-select">
                            <option value="">Todos los ministerios</option>
                            @foreach ($ministerios as $m)
                                <option value="{{ $m->id }}" @selected($ministerioId === (string) $m->id)>{{ $m->nombre }}</option>
                            @endforeach
                            <option value="sin" @selected($ministerioId === 'sin')>Sin ministerio</option>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Célula</label>
                        <select name="celula" class="form-select" data-buscador data-placeholder="Todas las células">
                            <option value="">Todas las células</option>
                            <option value="con">Solo los que están en alguna célula</option>
                            <option value="sin">Solo los que no están en ninguna célula</option>
                            @foreach ($celulasExport as $c)
                                <option value="{{ $c->id }}">{{ $c->codigo }} — {{ $c->nombre }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Rol en la célula</label>
                        <select name="rol" class="form-select">
                            <option value="">Todos</option>
                            @foreach (\App\Models\Celula::CARGOS as $clave => [$singular])
                                <option value="{{ $clave }}">{{ $singular }}</option>
                            @endforeach
                            <option value="INTEGRANTE">Integrante</option>
                        </select>
                    </div>
                    <div class="col-12">
                        <label class="form-label d-block">Tipo de persona <small class="text-muted text-lowercase">(ninguno marcado = todos)</small></label>
                        <div class="d-flex flex-wrap gap-2">
                            @foreach ($tipos as $tipo)
                                <input type="checkbox" class="btn-check" name="tipo[]" value="{{ $tipo->id }}" id="exp-tipo-{{ $tipo->id }}" @checked($tipoId == $tipo->id)>
                                <label class="btn btn-sm btn-outline-primary" for="exp-tipo-{{ $tipo->id }}">{{ $tipo->nombre }}</label>
                            @endforeach
                        </div>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Sexo</label>
                        <select name="sexo" class="form-select">
                            <option value="">Todos</option>
                            <option value="M" @selected($sexo === 'M')>Masculino</option>
                            <option value="F" @selected($sexo === 'F')>Femenino</option>
                            <option value="OTRO" @selected($sexo === 'OTRO')>Otro</option>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Estado</label>
                        <select name="estado" class="form-select">
                            <option value="">Todos</option>
                            <option value="1" @selected($estado === '1')>Activos</option>
                            <option value="0" @selected($estado === '0')>Inactivos</option>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Bautizado</label>
                        <select name="bautizado" class="form-select">
                            <option value="">Todos</option>
                            <option value="1">Sí</option>
                            <option value="0">No</option>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Edad</label>
                        <div class="input-group">
                            <input type="number" name="edad_desde" class="form-control" min="0" max="120" placeholder="desde">
                            <input type="number" name="edad_hasta" class="form-control" min="0" max="120" placeholder="hasta">
                        </div>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Cumpleaños en</label>
                        <select name="mes_cumple" class="form-select">
                            <option value="">Cualquier mes</option>
                            @foreach (['Enero', 'Febrero', 'Marzo', 'Abril', 'Mayo', 'Junio', 'Julio', 'Agosto', 'Setiembre', 'Octubre', 'Noviembre', 'Diciembre'] as $i => $mes)
                                <option value="{{ $i + 1 }}">{{ $mes }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Ordenar por</label>
                        <select name="orden" class="form-select">
                            @foreach (\App\Services\ExportadorPersonas::ORDENES as $clave => $texto)
                                <option value="{{ $clave }}">{{ $texto }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Hojas del Excel</label>
                        <select name="separar" class="form-select">
                            @foreach (\App\Services\ExportadorPersonas::SEPARAR as $clave => $texto)
                                <option value="{{ $clave }}">{{ $texto }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                {{-- Columnas --}}
                <hr class="my-3">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <h6 class="text-muted text-uppercase small fw-semibold mb-0">Columnas del reporte</h6>
                    <div class="small">
                        <a href="#" data-exp-columnas="todas">Marcar todas</a> ·
                        <a href="#" data-exp-columnas="ninguna">Ninguna</a> ·
                        <a href="#" data-exp-columnas="defecto">Por defecto</a>
                    </div>
                </div>
                <div class="row g-1">
                    @foreach ($colsExport as $clave => [$titulo, $tipoCol, $porDefecto])
                        <div class="col-6 col-md-4">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" name="columnas[]" value="{{ $clave }}" id="exp-col-{{ $clave }}"
                                       data-defecto="{{ $porDefecto ? 1 : 0 }}" @checked($porDefecto)>
                                <label class="form-check-label" for="exp-col-{{ $clave }}">{{ $titulo }}</label>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
            <div class="modal-footer">
                <small class="text-muted me-auto" id="exp-estado"></small>
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancelar</button>
                <button type="submit" class="btn btn-success" id="exp-boton">
                    <i class="bx bx-download me-1"></i> Descargar Excel
                </button>
            </div>
        </form>
    </div>
</div>

<script>
(function () {
    var form = document.getElementById('form-exportar');
    var boton = document.getElementById('exp-boton');
    var estado = document.getElementById('exp-estado');
    var error = document.getElementById('exp-error');
    var URL_DATOS = @json(route('personas.exportar'));
    var URL_SHEETJS = 'https://cdn.sheetjs.com/xlsx-0.20.3/package/dist/xlsx.full.min.js';

    function mostrarError(texto) {
        error.textContent = texto;
        error.classList.toggle('d-none', !texto);
        if (texto) error.scrollIntoView({ block: 'nearest' });
    }

    // La librería de Excel puede estar ya cargada por el modal de importar.
    function cargarSheetJS() {
        if (window.XLSX) return Promise.resolve();
        return new Promise(function (ok, falla) {
            var s = document.createElement('script');
            s.src = URL_SHEETJS;
            s.onload = ok;
            s.onerror = function () { falla(new Error('No se pudo cargar la librería de Excel. Revisa tu conexión a internet.')); };
            document.head.appendChild(s);
        });
    }

    // Atajos para marcar columnas
    document.querySelectorAll('[data-exp-columnas]').forEach(function (a) {
        a.addEventListener('click', function (e) {
            e.preventDefault();
            var modo = a.dataset.expColumnas;
            form.querySelectorAll('input[name="columnas[]"]').forEach(function (c) {
                c.checked = modo === 'todas' || (modo === 'defecto' && c.dataset.defecto === '1');
            });
        });
    });

    function nombreHoja(nombre, usados) {
        var base = String(nombre || 'Hoja').replace(/[\[\]:*?\/\\]/g, ' ').trim().slice(0, 31) || 'Hoja';
        var final = base, n = 2;
        while (usados[final.toLowerCase()]) { final = base.slice(0, 27) + ' (' + n++ + ')'; }
        usados[final.toLowerCase()] = true;
        return final;
    }

    function armarHoja(columnas, filas) {
        var datos = [columnas.map(function (c) { return c.titulo; })];
        filas.forEach(function (f) {
            datos.push(f.v.map(function (valor, i) {
                if (valor === null || valor === undefined) return '';
                if (columnas[i].tipo === 'fecha') {
                    // Número de fecha de Excel (días desde 30/12/1899): no depende de la zona horaria
                    var p = String(valor).split('-');
                    return (Date.UTC(+p[0], +p[1] - 1, +p[2]) - Date.UTC(1899, 11, 30)) / 86400000;
                }
                return valor;
            }));
        });
        var hoja = XLSX.utils.aoa_to_sheet(datos);
        // Formato dd/mm/aaaa en las columnas de fecha
        columnas.forEach(function (c, i) {
            if (c.tipo !== 'fecha') return;
            for (var fila = 1; fila < datos.length; fila++) {
                var celda = hoja[XLSX.utils.encode_cell({ r: fila, c: i })];
                if (celda && celda.t === 'n') celda.z = 'dd/mm/yyyy';
            }
        });
        // Ancho de cada columna según su contenido
        hoja['!cols'] = columnas.map(function (c, i) {
            var largo = datos.reduce(function (max, fila) {
                var v = columnas[i].tipo === 'fecha' && typeof fila[i] === 'number' ? '00/00/0000' : String(fila[i] ?? '');
                return Math.max(max, v.length);
            }, 0);
            return { wch: Math.min(Math.max(largo + 2, 8), 50) };
        });
        if (datos.length > 1) hoja['!autofilter'] = { ref: hoja['!ref'] };
        return hoja;
    }

    form.addEventListener('submit', function (e) {
        e.preventDefault();
        mostrarError('');

        var datos = new FormData(form);
        if (!datos.getAll('columnas[]').length) { mostrarError('Elige al menos una columna.'); return; }

        var params = new URLSearchParams();
        datos.forEach(function (valor, clave) { if (valor !== '') params.append(clave, valor); });

        boton.disabled = true;
        estado.textContent = 'Generando reporte...';

        Promise.all([
            fetch(URL_DATOS + '?' + params.toString(), { headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' } })
                .then(function (r) {
                    return r.json().catch(function () { return {}; }).then(function (j) {
                        if (!r.ok) throw new Error(j.errors ? Object.values(j.errors).flat().join(' ') : (j.message || 'No se pudo generar el reporte.'));
                        return j;
                    });
                }),
            cargarSheetJS()
        ]).then(function (res) {
            var r = res[0];
            if (!r.filas.length) { mostrarError('No hay personas con esos filtros.'); return; }

            // Agrupar filas por hoja, en el orden en que aparecen
            var grupos = {}, orden = [];
            r.filas.forEach(function (f) {
                if (!grupos[f.hoja]) { grupos[f.hoja] = []; orden.push(f.hoja); }
                grupos[f.hoja].push(f);
            });

            var libro = XLSX.utils.book_new(), usados = {};
            orden.forEach(function (h) {
                XLSX.utils.book_append_sheet(libro, armarHoja(r.columnas, grupos[h]), nombreHoja(h, usados));
            });

            var hoy = new Date();
            var fecha = hoy.getFullYear() + '-' + String(hoy.getMonth() + 1).padStart(2, '0') + '-' + String(hoy.getDate()).padStart(2, '0');
            XLSX.writeFile(libro, 'personas_' + fecha + '.xlsx');
            estado.textContent = r.filas.length + ' persona(s) exportada(s).';
        }).catch(function (err) {
            mostrarError(err.message);
            estado.textContent = '';
        }).finally(function () {
            boton.disabled = false;
        });
    });
})();
</script>
