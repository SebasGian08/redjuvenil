{{-- Campos del censo: los comparten el formulario público y la verificación. Recibe $registro y $redes --}}
@php($maxFecha = now()->toDateString())
<div class="row">
    <div class="col-md-4 mb-3">
        <label class="form-label" for="nombres">Nombres <span class="text-danger">*</span></label>
        <input type="text" id="nombres" name="nombres" maxlength="100" autocomplete="given-name" required
               class="form-control @error('nombres') is-invalid @enderror" value="{{ old('nombres', $registro->nombres) }}">
        @error('nombres')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
    <div class="col-md-4 mb-3">
        <label class="form-label" for="apellido_paterno">Apellido paterno <span class="text-danger">*</span></label>
        <input type="text" id="apellido_paterno" name="apellido_paterno" maxlength="80" required
               class="form-control @error('apellido_paterno') is-invalid @enderror" value="{{ old('apellido_paterno', $registro->apellido_paterno) }}">
        @error('apellido_paterno')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
    <div class="col-md-4 mb-3">
        <label class="form-label" for="apellido_materno">Apellido materno</label>
        <input type="text" id="apellido_materno" name="apellido_materno" maxlength="80"
               class="form-control @error('apellido_materno') is-invalid @enderror" value="{{ old('apellido_materno', $registro->apellido_materno) }}">
        @error('apellido_materno')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>

    <div class="col-md-4 mb-3">
        <label class="form-label" for="celular">Celular <span class="text-danger">*</span></label>
        <input type="tel" id="celular" name="celular" maxlength="30" autocomplete="tel" placeholder="9XX XXX XXX" required
               class="form-control @error('celular') is-invalid @enderror" value="{{ old('celular', $registro->celular) }}">
        @error('celular')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
    <div class="col-md-4 mb-3">
        <label class="form-label" for="fecha_nacimiento">Fecha de nacimiento <span class="text-danger">*</span></label>
        <input type="date" id="fecha_nacimiento" name="fecha_nacimiento" max="{{ $maxFecha }}" required
               class="form-control @error('fecha_nacimiento') is-invalid @enderror"
               value="{{ old('fecha_nacimiento', $registro->fecha_nacimiento?->format('Y-m-d')) }}">
        @error('fecha_nacimiento')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
    <div class="col-md-4 mb-3">
        <span class="form-label d-block">Sexo <span class="text-danger">*</span></span>
        <div class="btn-group w-100" role="group" aria-label="Sexo">
            @foreach (['M' => 'Masculino', 'F' => 'Femenino'] as $valor => $texto)
                <input type="radio" class="btn-check" name="sexo" id="sexo-{{ $valor }}" value="{{ $valor }}" autocomplete="off" required
                       @checked(old('sexo', $registro->sexo) === $valor)>
                <label class="btn btn-outline-primary" for="sexo-{{ $valor }}">{{ $texto }}</label>
            @endforeach
        </div>
        @error('sexo')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
    </div>

    <div class="col-md-8 mb-3">
        <label class="form-label" for="direccion">Dirección <span class="text-danger">*</span></label>
        <input type="text" id="direccion" name="direccion" maxlength="250" autocomplete="street-address" required
               class="form-control @error('direccion') is-invalid @enderror" value="{{ old('direccion', $registro->direccion) }}">
        @error('direccion')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
    <div class="col-md-4 mb-3">
        <label class="form-label" for="distrito">Distrito <span class="text-danger">*</span></label>
        <input type="text" id="distrito" name="distrito" maxlength="80" required
               class="form-control @error('distrito') is-invalid @enderror" value="{{ old('distrito', $registro->distrito) }}">
        @error('distrito')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>

    @php($red = (string) old('ministerio_id', $registro->exists ? (int) $registro->ministerio_id : ''))
    <div class="col-12 mb-3">
        <label class="form-label" for="ministerio_id">¿A qué red pertenece? <span class="text-danger">*</span></label>
        <select id="ministerio_id" name="ministerio_id" required class="form-select @error('ministerio_id') is-invalid @enderror">
            <option value="">— Seleccionar —</option>
            @foreach ($redes as $m)
                <option value="{{ $m->id }}" @selected($red === (string) $m->id)>{{ $m->nombre }}{{ $m->descripcion ? " ({$m->descripcion})" : '' }}</option>
            @endforeach
            <option value="0" @selected($red === '0')>Ninguna o no sé</option>
        </select>
        @error('ministerio_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>

    @php($bautizado = (string) old('bautizado', $registro->exists ? $registro->bautizado : ''))
    <div class="col-md-6 mb-3">
        <span class="form-label d-block">¿Está bautizado(a)? <span class="text-danger">*</span></span>
        <div class="btn-group w-100" role="group" aria-label="¿Está bautizado(a)?">
            @foreach (['1' => 'Sí', '0' => 'No'] as $valor => $texto)
                <input type="radio" class="btn-check" name="bautizado" id="bautizado-{{ $valor }}" value="{{ $valor }}" autocomplete="off" required
                       @checked($bautizado === (string) $valor)>
                <label class="btn btn-outline-primary" for="bautizado-{{ $valor }}">{{ $texto }}</label>
            @endforeach
        </div>
        @error('bautizado')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
    </div>
    <div class="col-md-6 mb-3 {{ $bautizado === '1' ? '' : 'd-none' }}" id="bloque-bautismo">
        <label class="form-label" for="fecha_bautismo">Fecha de bautismo</label>
        <input type="date" id="fecha_bautismo" name="fecha_bautismo" max="{{ $maxFecha }}"
               class="form-control @error('fecha_bautismo') is-invalid @enderror"
               value="{{ old('fecha_bautismo', $registro->fecha_bautismo?->format('Y-m-d')) }}">
        @error('fecha_bautismo')<div class="invalid-feedback">{{ $message }}</div>@enderror
        <div class="form-text">Si no recuerdas la fecha, déjala vacía.</div>
    </div>
</div>

<div class="row">
    <div class="col-md-6 mb-3">
        <label class="form-label" for="grado_instruccion">Grado de instrucción <span class="text-danger">*</span></label>
        <select id="grado_instruccion" name="grado_instruccion" required class="form-select @error('grado_instruccion') is-invalid @enderror">
            <option value="">— Seleccionar —</option>
            @foreach (\App\Models\Persona::GRADOS as $valor => $texto)
                <option value="{{ $valor }}" @selected(old('grado_instruccion', $registro->grado_instruccion) === $valor)>{{ $texto }}</option>
            @endforeach
        </select>
        @error('grado_instruccion')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
    <div class="col-md-6 mb-3">
        <label class="form-label" for="profesion">Profesión</label>
        <input type="text" id="profesion" name="profesion" maxlength="100"
               class="form-control @error('profesion') is-invalid @enderror" value="{{ old('profesion', $registro->profesion) }}">
        @error('profesion')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
</div>

<h6 class="mt-2 mb-3">En caso de emergencia llamar a</h6>
<div class="row">
    <div class="col-md-6 mb-3">
        <label class="form-label" for="emergencia_nombre">Nombre del contacto <span class="text-danger">*</span></label>
        <input type="text" id="emergencia_nombre" name="emergencia_nombre" maxlength="150" placeholder="Ej.: Rosa Pérez (mamá)" required
               class="form-control @error('emergencia_nombre') is-invalid @enderror" value="{{ old('emergencia_nombre', $registro->emergencia_nombre) }}">
        @error('emergencia_nombre')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
    <div class="col-md-6 mb-3">
        <label class="form-label" for="emergencia_celular">Celular del contacto <span class="text-danger">*</span></label>
        <input type="tel" id="emergencia_celular" name="emergencia_celular" maxlength="30" placeholder="9XX XXX XXX" required
               class="form-control @error('emergencia_celular') is-invalid @enderror" value="{{ old('emergencia_celular', $registro->emergencia_celular) }}">
        @error('emergencia_celular')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
</div>

<script>
    // La fecha de bautismo solo se pide a quien está bautizado
    document.querySelectorAll('input[name="bautizado"]').forEach(function (radio) {
        radio.addEventListener('change', function () {
            var si = document.getElementById('bautizado-1').checked;
            document.getElementById('bloque-bautismo').classList.toggle('d-none', !si);
            if (!si) document.getElementById('fecha_bautismo').value = '';
        });
    });
</script>
