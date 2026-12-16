{{-- Modal: importar personas desde Excel --}}
@php($tiposActivos = $tipos->where('estado', 1)->pluck('nombre')->values())
@php($ministeriosImport = $ministerios->where('estado', 1)->map(fn ($m) => $m->codigo ?: $m->nombre)->values())

<div class="modal fade" id="modalImportar" tabindex="-1" aria-hidden="true" data-bs-backdrop="static">
    <div class="modal-dialog modal-xl modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="bx bx-spreadsheet me-1 text-success"></i> Importar personas desde Excel</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>

            <div class="modal-body">
                {{-- Paso 1: plantilla e instrucciones --}}
                <div id="imp-paso-plantilla">
                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                        <div>
                            <h6 class="mb-1">1. Descarga la plantilla y llénala</h6>
                            <small class="text-muted">Una persona por fila. No cambies los títulos de la primera fila. Máximo {{ $maxFilasImport }} filas.</small>
                        </div>
                        <button type="button" class="btn btn-success" id="imp-descargar">
                            <i class="bx bx-download me-1"></i> Descargar plantilla
                        </button>
                    </div>

                    <div class="table-responsive border rounded mb-4">
                        <table class="table table-sm mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>Columna</th>
                                    <th>¿Obligatorio?</th>
                                    <th>Formato / valores</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($columnasImport as $clave => [$titulo, $obligatorio, $ayuda])
                                    <tr>
                                        <td><strong>{{ $titulo }}</strong></td>
                                        <td>
                                            @if ($obligatorio)
                                                <span class="badge bg-danger">Obligatorio</span>
                                            @else
                                                <span class="badge bg-label-secondary">Opcional</span>
                                            @endif
                                        </td>
                                        <td class="small">
                                            {{ $ayuda }}
                                            @if ($clave === 'tipo_persona')
                                                : @foreach ($tiposActivos as $t)<code>{{ $t }}</code>@if (! $loop->last), @endif @endforeach
                                            @endif
                                            @if ($clave === 'ministerio')
                                                : @foreach ($ministeriosImport as $m)<code>{{ $m }}</code>@if (! $loop->last), @endif @endforeach
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    <h6 class="mb-2">2. Sube el archivo</h6>
                    <input type="file" class="form-control" id="imp-archivo" accept=".xlsx,.xls,.csv">
                    <div class="form-text">Formatos: .xlsx, .xls o .csv. Antes de guardar verás qué se va a cargar.</div>
                    <div class="alert alert-danger mt-3 mb-0 d-none" id="imp-error-archivo"></div>
                </div>

                {{-- Cargando --}}
                <div id="imp-cargando" class="text-center py-5 d-none">
                    <div class="spinner-border text-primary mb-2" role="status"></div>
                    <p class="mb-0 text-muted" id="imp-cargando-texto">Revisando el archivo...</p>
                </div>

                {{-- Paso 3: vista previa --}}
                <div id="imp-paso-revision" class="d-none">
                    <div class="d-flex flex-wrap gap-2 mb-3" id="imp-resumen"></div>

                    <div class="btn-group btn-group-sm mb-2" role="group">
                        <button type="button" class="btn btn-outline-secondary active" data-filtro="todas">Todas</button>
                        <button type="button" class="btn btn-outline-success" data-filtro="ok">Correctas</button>
                        <button type="button" class="btn btn-outline-danger" data-filtro="error">Con errores</button>
                    </div>

                    <div class="table-responsive border rounded" style="max-height: 50vh;">
                        <table class="table table-sm table-hover mb-0">
                            <thead class="table-light" style="position: sticky; top: 0; z-index: 1;">
                                <tr>
                                    <th>Fila</th>
                                    <th>Estado</th>
                                    <th>Nombre completo</th>
                                    <th>Tipo</th>
                                    <th>Ministerio</th>
                                    <th>Sexo</th>
                                    <th>Nacimiento</th>
                                    <th>Celular</th>
                                    <th>Bautizado</th>
                                    <th>Observación</th>
                                </tr>
                            </thead>
                            <tbody id="imp-tabla"></tbody>
                        </table>
                    </div>
                </div>
            </div>

            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary d-none" id="imp-otro">
                    <i class="bx bx-arrow-back me-1"></i> Elegir otro archivo
                </button>
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancelar</button>
                <button type="button" class="btn btn-primary d-none" id="imp-confirmar">
                    <i class="bx bx-upload me-1"></i> <span>Importar</span>
                </button>
            </div>
        </div>
    </div>
</div>

{{-- Lector de Excel en el navegador (SheetJS) --}}
<script src="https://cdn.sheetjs.com/xlsx-0.20.3/package/dist/xlsx.full.min.js"></script>
<script>
(function () {
    var COLUMNAS = @json($columnasImport);
    var TIPOS = @json($tiposActivos);
    var MINISTERIOS = @json($ministeriosImport);
    var URL_REVISAR = @json(route('personas.importar.revisar'));
    var URL_IMPORTAR = @json(route('personas.importar'));
    var CSRF = document.querySelector('meta[name="csrf-token"]').content;
    var SEXOS = { M: 'Masculino', F: 'Femenino', OTRO: 'Otro' };

    var $ = function (id) { return document.getElementById(id); };
    var filasLeidas = [];
    var revision = null;

    function normalizar(texto) {
        return String(texto || '').replace('*', '').trim().toLowerCase()
            .normalize('NFD').replace(/[̀-ͯ]/g, '').replace(/\s+/g, ' ');
    }

    // título normalizado => clave interna
    var MAPA = {};
    Object.keys(COLUMNAS).forEach(function (clave) { MAPA[normalizar(COLUMNAS[clave][0])] = clave; });

    function mostrar(paso) {
        $('imp-paso-plantilla').classList.toggle('d-none', paso !== 'plantilla');
        $('imp-cargando').classList.toggle('d-none', paso !== 'cargando');
        $('imp-paso-revision').classList.toggle('d-none', paso !== 'revision');
        $('imp-otro').classList.toggle('d-none', paso !== 'revision');
        $('imp-confirmar').classList.toggle('d-none', paso !== 'revision');
    }

    function errorArchivo(msg) {
        var el = $('imp-error-archivo');
        el.textContent = msg || '';
        el.classList.toggle('d-none', !msg);
    }

    function reiniciar() {
        filasLeidas = [];
        revision = null;
        $('imp-archivo').value = '';
        errorArchivo('');
        mostrar('plantilla');
    }

    function esc(v) {
        return String(v == null ? '' : v).replace(/[&<>"']/g, function (c) {
            return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
        });
    }

    function fechaTexto(iso) {
        if (!iso) return '';
        var p = iso.split('-');
        return p[2] + '/' + p[1] + '/' + p[0];
    }

    // ---- Descargar plantilla ----
    $('imp-descargar').addEventListener('click', function () {
        var claves = Object.keys(COLUMNAS);
        var titulos = claves.map(function (c) { return COLUMNAS[c][0] + (COLUMNAS[c][1] ? ' *' : ''); });
        var ejemplo = {
            nombres: 'Juan Carlos', apellido_paterno: 'Pérez', apellido_materno: 'García',
            tipo_persona: TIPOS[0] || 'MIEMBRO', ministerio: MINISTERIOS[0] || '', sexo: 'M', fecha_nacimiento: '15/03/2005',
            celular: '987654321', telefono: '', email: 'juan@correo.com', direccion: 'Av. Principal 123',
            fecha_conversion: '10/01/2020', bautizado: 'SI', fecha_bautismo: '', observaciones: 'Fila de ejemplo: bórrala antes de subir'
        };

        var hoja = XLSX.utils.aoa_to_sheet([titulos, claves.map(function (c) { return ejemplo[c] || ''; })]);
        hoja['!cols'] = claves.map(function (c) { return { wch: Math.max(14, COLUMNAS[c][0].length + 4) }; });
        // Todas las celdas como texto para que Excel no cambie fechas ni números
        claves.forEach(function (c, i) {
            for (var f = 1; f <= 1000; f++) {
                var ref = XLSX.utils.encode_cell({ r: f, c: i });
                if (!hoja[ref]) hoja[ref] = { t: 's', v: '' };
                hoja[ref].z = '@';
            }
        });
        hoja['!ref'] = XLSX.utils.encode_range({ s: { r: 0, c: 0 }, e: { r: 1000, c: claves.length - 1 } });

        var ayuda = [['Columna', '¿Obligatorio?', 'Formato / valores']];
        claves.forEach(function (c) {
            var texto = COLUMNAS[c][2];
            if (c === 'tipo_persona') texto += ': ' + TIPOS.join(', ');
            if (c === 'ministerio') texto += ': ' + MINISTERIOS.join(', ');
            ayuda.push([COLUMNAS[c][0], COLUMNAS[c][1] ? 'SÍ' : 'No', texto]);
        });
        var hojaAyuda = XLSX.utils.aoa_to_sheet(ayuda);
        hojaAyuda['!cols'] = [{ wch: 22 }, { wch: 14 }, { wch: 60 }];

        var libro = XLSX.utils.book_new();
        XLSX.utils.book_append_sheet(libro, hoja, 'Personas');
        XLSX.utils.book_append_sheet(libro, hojaAyuda, 'Instrucciones');
        XLSX.writeFile(libro, 'plantilla_personas.xlsx');
    });

    // ---- Leer archivo ----
    $('imp-archivo').addEventListener('change', function () {
        errorArchivo('');
        var archivo = this.files[0];
        if (!archivo) return;

        var lector = new FileReader();
        lector.onload = function (e) {
            try {
                // raw: true => en CSV las fechas quedan como texto (dd/mm/aaaa) y no se leen al estilo de EE. UU.
                var libro = XLSX.read(new Uint8Array(e.target.result), { type: 'array', cellDates: true, raw: true });
                var hoja = libro.Sheets[libro.SheetNames[0]];
                var datos = XLSX.utils.sheet_to_json(hoja, { header: 1, raw: true, defval: '' });
                leerFilas(datos);
            } catch (err) {
                errorArchivo('No se pudo leer el archivo. Verifica que sea un Excel válido.');
            }
        };
        lector.readAsArrayBuffer(archivo);
    });

    function valorCelda(v) {
        if (v instanceof Date) {
            var d = String(v.getDate()).padStart(2, '0');
            var m = String(v.getMonth() + 1).padStart(2, '0');
            return d + '/' + m + '/' + v.getFullYear();
        }
        return v === null || v === undefined ? '' : String(v).trim();
    }

    function leerFilas(datos) {
        if (!datos.length) { errorArchivo('El archivo está vacío.'); return; }

        var cabecera = datos[0].map(normalizar);
        var indices = {};
        cabecera.forEach(function (titulo, i) { if (MAPA[titulo]) indices[MAPA[titulo]] = i; });

        var faltan = Object.keys(COLUMNAS).filter(function (c) { return COLUMNAS[c][1] && indices[c] === undefined; })
            .map(function (c) { return COLUMNAS[c][0]; });
        if (faltan.length) {
            errorArchivo('Faltan columnas obligatorias: ' + faltan.join(', ') + '. Usa la plantilla sin cambiar los títulos.');
            return;
        }

        filasLeidas = [];
        for (var f = 1; f < datos.length; f++) {
            var fila = {}, vacia = true;
            Object.keys(indices).forEach(function (clave) {
                var v = valorCelda(datos[f][indices[clave]]);
                if (v !== '') vacia = false;
                fila[clave] = v;
            });
            if (!vacia) filasLeidas.push(fila);
        }

        if (!filasLeidas.length) { errorArchivo('El archivo no tiene filas con datos.'); return; }
        enviar(URL_REVISAR, 'Revisando ' + filasLeidas.length + ' fila(s)...', mostrarRevision);
    }

    function enviar(url, texto, alTerminar) {
        $('imp-cargando-texto').textContent = texto;
        mostrar('cargando');

        fetch(url, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': CSRF },
            body: JSON.stringify({ filas: filasLeidas })
        })
        .then(function (r) {
            return r.json().then(function (json) { return { ok: r.ok, json: json }; });
        })
        .then(function (res) {
            if (!res.ok) {
                var msg = res.json.message || 'Ocurrió un error al procesar el archivo.';
                if (res.json.errors) msg = Object.values(res.json.errors).flat().join(' ');
                mostrar('plantilla');
                errorArchivo(msg);
                return;
            }
            alTerminar(res.json);
        })
        .catch(function () {
            mostrar('plantilla');
            errorArchivo('No se pudo conectar con el servidor. Intenta de nuevo.');
        });
    }

    // ---- Vista previa ----
    function mostrarRevision(json) {
        revision = json;

        var advert = json.filas.filter(function (f) { return !f.errores.length && f.advertencias.length; }).length;
        $('imp-resumen').innerHTML =
            '<span class="badge bg-label-primary fs-6">' + json.total + ' fila(s) leídas</span>' +
            '<span class="badge bg-label-success fs-6"><i class="bx bx-check"></i> ' + json.correctas + ' correctas</span>' +
            (json.con_error ? '<span class="badge bg-label-danger fs-6"><i class="bx bx-x"></i> ' + json.con_error + ' con errores</span>' : '') +
            (advert ? '<span class="badge bg-label-warning fs-6"><i class="bx bx-error"></i> ' + advert + ' con advertencias</span>' : '') +
            (json.con_error
                ? '<div class="w-100 small text-danger">Las filas con errores <strong>no se importarán</strong>. Corrígelas en el Excel y vuelve a subirlo, o importa solo las correctas.</div>'
                : '<div class="w-100 small text-success">Todo está correcto. Revisa los datos y confirma la importación.</div>');

        $('imp-tabla').innerHTML = json.filas.map(function (f) {
            var d = f.datos, conError = f.errores.length > 0;
            var estado = conError
                ? '<span class="badge bg-danger">Error</span>'
                : (f.advertencias.length ? '<span class="badge bg-warning">Revisar</span>' : '<span class="badge bg-success">OK</span>');
            var obs = f.errores.map(function (e) { return '<div class="text-danger">• ' + esc(e) + '</div>'; }).join('') +
                      f.advertencias.map(function (a) { return '<div class="text-warning">• ' + esc(a) + '</div>'; }).join('');
            var nombre = [d.nombres, d.apellido_paterno, d.apellido_materno].filter(Boolean).join(' ');
            var leida = filasLeidas[f.fila - 2] || {};
            var tipo = leida.tipo_persona || '';
            var ministerio = leida.ministerio || '';

            return '<tr data-estado="' + (conError ? 'error' : 'ok') + '" class="' + (conError ? 'table-danger' : '') + '">' +
                '<td>' + f.fila + '</td>' +
                '<td>' + estado + '</td>' +
                '<td>' + (esc(nombre) || '<em class="text-muted">vacío</em>') + '</td>' +
                '<td>' + esc(tipo) + '</td>' +
                '<td>' + esc(ministerio) + '</td>' +
                '<td>' + esc(SEXOS[d.sexo] || '') + '</td>' +
                '<td>' + fechaTexto(d.fecha_nacimiento) + '</td>' +
                '<td>' + esc(d.celular) + '</td>' +
                '<td>' + (d.bautizado ? 'Sí' + (d.fecha_bautismo ? ' · ' + fechaTexto(d.fecha_bautismo) : '') : 'No') + '</td>' +
                '<td class="small" style="min-width: 220px;">' + (obs || '<span class="text-muted">—</span>') + '</td>' +
                '</tr>';
        }).join('');

        var boton = $('imp-confirmar');
        boton.disabled = json.correctas === 0;
        boton.querySelector('span').textContent = json.correctas === 0
            ? 'No hay filas para importar'
            : 'Importar ' + json.correctas + ' persona(s)';

        filtrar('todas');
        mostrar('revision');
    }

    function filtrar(tipo) {
        document.querySelectorAll('#modalImportar [data-filtro]').forEach(function (b) {
            b.classList.toggle('active', b.dataset.filtro === tipo);
        });
        document.querySelectorAll('#imp-tabla tr').forEach(function (tr) {
            tr.classList.toggle('d-none', tipo !== 'todas' && tr.dataset.estado !== tipo);
        });
    }

    document.querySelectorAll('#modalImportar [data-filtro]').forEach(function (b) {
        b.addEventListener('click', function () { filtrar(b.dataset.filtro); });
    });

    // ---- Confirmar ----
    $('imp-confirmar').addEventListener('click', function () {
        if (!revision || !revision.correctas) return;
        var msg = '¿Importar ' + revision.correctas + ' persona(s)?' +
            (revision.con_error ? '\n\n' + revision.con_error + ' fila(s) con errores se omitirán.' : '');
        if (!confirm(msg)) return;

        enviar(URL_IMPORTAR, 'Guardando personas...', function () {
            window.location.reload();
        });
    });

    $('imp-otro').addEventListener('click', reiniciar);
    $('modalImportar').addEventListener('hidden.bs.modal', reiniciar);
})();
</script>
