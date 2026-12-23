@extends('layouts.app')

@php($editando = $persona->exists)

@section('title', $editando ? 'Editar persona' : 'Nueva persona')

@section('content')
    <h4 class="fw-bold mb-3">
        <span class="text-muted fw-light">Congregación / <a href="{{ route('personas.index') }}">Personas</a> /</span>
        {{ $editando ? 'Editar ' . $persona->nombre_completo : 'Nueva persona' }}
    </h4>

    <form method="POST" action="{{ $editando ? route('personas.update', $persona) : route('personas.store') }}">
        @csrf
        @if ($editando)
            @method('PUT')
        @endif

        <div class="row">
            {{-- Datos personales --}}
            <div class="col-lg-8 mb-4">
                <div class="card h-100">
                    <h5 class="card-header">Datos personales</h5>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-4 mb-3">
                                <label class="form-label" for="nombres">Nombres <span class="text-danger">*</span></label>
                                <input type="text" id="nombres" name="nombres" maxlength="100"
                                       class="form-control @error('nombres') is-invalid @enderror"
                                       value="{{ old('nombres', $persona->nombres) }}" required autofocus>
                                @error('nombres')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-md-4 mb-3">
                                <label class="form-label" for="apellido_paterno">Apellido paterno</label>
                                <input type="text" id="apellido_paterno" name="apellido_paterno" maxlength="80"
                                       class="form-control @error('apellido_paterno') is-invalid @enderror"
                                       value="{{ old('apellido_paterno', $persona->apellido_paterno) }}">
                                @error('apellido_paterno')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-md-4 mb-3">
                                <label class="form-label" for="apellido_materno">Apellido materno</label>
                                <input type="text" id="apellido_materno" name="apellido_materno" maxlength="80"
                                       class="form-control @error('apellido_materno') is-invalid @enderror"
                                       value="{{ old('apellido_materno', $persona->apellido_materno) }}">
                                @error('apellido_materno')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-4 mb-3">
                                <label class="form-label" for="fecha_nacimiento">Fecha de nacimiento</label>
                                <input type="date" id="fecha_nacimiento" name="fecha_nacimiento" max="{{ now()->toDateString() }}"
                                       class="form-control @error('fecha_nacimiento') is-invalid @enderror"
                                       value="{{ old('fecha_nacimiento', $persona->fecha_nacimiento?->format('Y-m-d')) }}">
                                <div class="form-text" id="edad-texto">
                                    @if ($persona->edad !== null) {{ $persona->edad }} años @endif
                                </div>
                                @error('fecha_nacimiento')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-md-4 mb-3">
                                <label class="form-label" for="sexo">Sexo</label>
                                <select id="sexo" name="sexo" class="form-select @error('sexo') is-invalid @enderror">
                                    <option value="">— Seleccionar —</option>
                                    <option value="M" @selected(old('sexo', $persona->sexo) === 'M')>Masculino</option>
                                    <option value="F" @selected(old('sexo', $persona->sexo) === 'F')>Femenino</option>
                                    <option value="OTRO" @selected(old('sexo', $persona->sexo) === 'OTRO')>Otro</option>
                                </select>
                                @error('sexo')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-md-4 mb-3">
                                <label class="form-label" for="tipo_persona_id">Tipo de persona <span class="text-danger">*</span></label>
                                <select id="tipo_persona_id" name="tipo_persona_id" class="form-select @error('tipo_persona_id') is-invalid @enderror" required>
                                    <option value="">— Seleccionar —</option>
                                    @foreach ($tipos as $tipo)
                                        <option value="{{ $tipo->id }}" data-tipo="{{ $tipo->nombre }}" @selected(old('tipo_persona_id', $persona->tipo_persona_id) == $tipo->id)>
                                            {{ $tipo->nombre }}{{ $tipo->estado ? '' : ' (inactivo)' }}
                                        </option>
                                    @endforeach
                                </select>
                                @error('tipo_persona_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                <div class="form-text">Si está bautizado(a) pasa a BAUTIZADO, salvo que tenga una función (tutor, timoteo, servidor...).</div>
                            </div>
                        </div>

                        <h6 class="mt-2 mb-3 text-muted text-uppercase small">Contacto</h6>
                        <div class="row">
                            <div class="col-md-4 mb-3">
                                <label class="form-label" for="celular">Celular</label>
                                <div class="input-group input-group-merge">
                                    <span class="input-group-text"><i class="bx bx-mobile"></i></span>
                                    <input type="tel" id="celular" name="celular" maxlength="30"
                                           class="form-control @error('celular') is-invalid @enderror"
                                           value="{{ old('celular', $persona->celular) }}" placeholder="9XX XXX XXX">
                                </div>
                                @error('celular')<div class="text-danger small">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-md-4 mb-3">
                                <label class="form-label" for="telefono">Teléfono</label>
                                <div class="input-group input-group-merge">
                                    <span class="input-group-text"><i class="bx bx-phone"></i></span>
                                    <input type="tel" id="telefono" name="telefono" maxlength="30"
                                           class="form-control @error('telefono') is-invalid @enderror"
                                           value="{{ old('telefono', $persona->telefono) }}">
                                </div>
                                @error('telefono')<div class="text-danger small">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-md-4 mb-3">
                                <label class="form-label" for="email">Correo</label>
                                <div class="input-group input-group-merge">
                                    <span class="input-group-text"><i class="bx bx-envelope"></i></span>
                                    <input type="email" id="email" name="email" maxlength="150"
                                           class="form-control @error('email') is-invalid @enderror"
                                           value="{{ old('email', $persona->email) }}">
                                </div>
                                @error('email')<div class="text-danger small">{{ $message }}</div>@enderror
                            </div>
                        </div>

                        <div class="mb-0">
                            <label class="form-label" for="direccion">Dirección</label>
                            <input type="text" id="direccion" name="direccion" maxlength="250"
                                   class="form-control @error('direccion') is-invalid @enderror"
                                   value="{{ old('direccion', $persona->direccion) }}">
                            @error('direccion')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>

                        <div class="row mt-3">
                            <div class="col-md-4 mb-3">
                                <label class="form-label" for="distrito">Distrito</label>
                                <input type="text" id="distrito" name="distrito" maxlength="80"
                                       class="form-control @error('distrito') is-invalid @enderror"
                                       value="{{ old('distrito', $persona->distrito) }}">
                                @error('distrito')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-md-4 mb-3">
                                <label class="form-label" for="grado_instruccion">Grado de instrucción</label>
                                <select id="grado_instruccion" name="grado_instruccion" class="form-select @error('grado_instruccion') is-invalid @enderror">
                                    <option value="">— Seleccionar —</option>
                                    @foreach (\App\Models\Persona::GRADOS as $valor => $texto)
                                        <option value="{{ $valor }}" @selected(old('grado_instruccion', $persona->grado_instruccion) === $valor)>{{ $texto }}</option>
                                    @endforeach
                                </select>
                                @error('grado_instruccion')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-md-4 mb-3">
                                <label class="form-label" for="profesion">Profesión</label>
                                <input type="text" id="profesion" name="profesion" maxlength="100"
                                       class="form-control @error('profesion') is-invalid @enderror"
                                       value="{{ old('profesion', $persona->profesion) }}">
                                @error('profesion')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-md-8 mb-3">
                                <label class="form-label" for="emergencia_nombre">En caso de emergencia llamar a</label>
                                <input type="text" id="emergencia_nombre" name="emergencia_nombre" maxlength="150"
                                       class="form-control @error('emergencia_nombre') is-invalid @enderror"
                                       value="{{ old('emergencia_nombre', $persona->emergencia_nombre) }}">
                                @error('emergencia_nombre')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-md-4 mb-3">
                                <label class="form-label" for="emergencia_celular">Celular de emergencia</label>
                                <input type="text" id="emergencia_celular" name="emergencia_celular" maxlength="30"
                                       class="form-control @error('emergencia_celular') is-invalid @enderror"
                                       value="{{ old('emergencia_celular', $persona->emergencia_celular) }}">
                                @error('emergencia_celular')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                        </div>

                        {{-- Ministerios --}}
                        @php($marcados = collect(old('ministerios', $ministeriosPersona->keys()->all()))->map(fn ($id) => (int) $id))
                        <h6 class="mt-4 mb-2 text-muted text-uppercase small">Ministerios</h6>
                        <div class="d-flex flex-wrap gap-2">
                            @forelse ($ministerios as $m)
                                @php($desde = $ministeriosPersona->get($m->id)?->pivot->fecha_inicio)
                                <input type="checkbox" class="btn-check" name="ministerios[]" value="{{ $m->id }}" id="min-{{ $m->id }}"
                                       autocomplete="off" @checked($marcados->contains($m->id))>
                                <label class="btn btn-outline-primary" for="min-{{ $m->id }}"
                                       title="{{ $m->descripcion }}{{ $desde ? ' · desde ' . \Carbon\Carbon::parse($desde)->format('d/m/Y') : '' }}">
                                    <i class="bx bx-check me-1"></i>{{ $m->nombre }}{{ $m->estado ? '' : ' (inactivo)' }}
                                </label>
                            @empty
                                <span class="text-muted small">No hay ministerios activos. Créalos en Configuración → Ministerios.</span>
                            @endforelse
                        </div>
                        @error('ministerios')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                        @error('ministerios.*')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                        <div class="form-text">
                            Marca uno o varios. Si desmarcas uno, la persona sale de ese ministerio con fecha de hoy y queda en su historia.
                            @if ($ministeriosPersona->isNotEmpty())
                                <br>Actualmente:
                                @foreach ($ministeriosPersona as $m)
                                    <strong>{{ $m->nombre }}</strong> desde {{ \Carbon\Carbon::parse($m->pivot->fecha_inicio)->format('d/m/Y') }}@if (! $loop->last), @endif
                                @endforeach
                            @endif
                        </div>
                    </div>
                </div>
            </div>

            {{-- Vida espiritual --}}
            <div class="col-lg-4 mb-4">
                <div class="card h-100">
                    <h5 class="card-header">Vida espiritual</h5>
                    <div class="card-body">
                        <div class="mb-3">
                            <label class="form-label" for="fecha_conversion">Fecha de conversión</label>
                            <input type="date" id="fecha_conversion" name="fecha_conversion" max="{{ now()->toDateString() }}"
                                   class="form-control @error('fecha_conversion') is-invalid @enderror"
                                   value="{{ old('fecha_conversion', $persona->fecha_conversion?->format('Y-m-d')) }}">
                            @error('fecha_conversion')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        @php($esBautizado = (bool) old('bautizado', $persona->bautizado || $persona->fecha_bautismo))
                        <div class="mb-3">
                            <label class="form-label d-block">¿Está bautizado(a)?</label>
                            <div class="btn-group w-100" role="group">
                                <input type="radio" class="btn-check" name="bautizado" id="bautizado-no" value="0" autocomplete="off" @checked(! $esBautizado)>
                                <label class="btn btn-outline-secondary" for="bautizado-no">No</label>
                                <input type="radio" class="btn-check" name="bautizado" id="bautizado-si" value="1" autocomplete="off" @checked($esBautizado)>
                                <label class="btn btn-outline-primary" for="bautizado-si"><i class="bx bx-water me-1"></i>Sí</label>
                            </div>
                        </div>
                        <div class="mb-3 {{ $esBautizado ? '' : 'd-none' }}" id="bloque-fecha-bautismo">
                            <label class="form-label" for="fecha_bautismo">Fecha de bautismo <small class="text-muted">(opcional)</small></label>
                            <input type="date" id="fecha_bautismo" name="fecha_bautismo" max="{{ now()->toDateString() }}"
                                   class="form-control @error('fecha_bautismo') is-invalid @enderror"
                                   value="{{ old('fecha_bautismo', $persona->fecha_bautismo?->format('Y-m-d')) }}">
                            @error('fecha_bautismo')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            <div class="form-text">Si no recuerdas la fecha, déjala vacía.</div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label" for="observaciones">Observaciones</label>
                            <textarea id="observaciones" name="observaciones" rows="5" maxlength="2000"
                                      class="form-control @error('observaciones') is-invalid @enderror">{{ old('observaciones', $persona->observaciones) }}</textarea>
                            @error('observaciones')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="mb-0">
                            <label class="form-label" for="estado">Estado</label>
                            <select id="estado" name="estado" class="form-select">
                                <option value="1" @selected(old('estado', $persona->estado) == 1)>Activo</option>
                                <option value="0" @selected(old('estado', $persona->estado) == 0)>Inactivo</option>
                            </select>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="d-flex gap-2">
            <button type="submit" class="btn btn-primary"><i class="bx bx-save me-1"></i> Guardar</button>
            <a href="{{ route('personas.index') }}" class="btn btn-outline-secondary">Cancelar</a>
        </div>
    </form>
@endsection

@push('scripts')
<script>
    // Mostrar la fecha de bautismo solo si está bautizado
    document.querySelectorAll('input[name="bautizado"]').forEach(function (radio) {
        radio.addEventListener('change', function () {
            var si = document.getElementById('bautizado-si').checked;
            document.getElementById('bloque-fecha-bautismo').classList.toggle('d-none', !si);
            if (!si) document.getElementById('fecha_bautismo').value = '';
            ajustarTipo(si);
        });
    });

    // Bautizado <-> tipo BAUTIZADO (el servidor aplica la misma regla al guardar)
    var TIPOS_BASE = @json(\App\Models\TipoPersona::BASE);
    var TIPO_BAUTIZADO = @json(\App\Models\TipoPersona::BAUTIZADO);
    var selTipo = document.getElementById('tipo_persona_id');

    function ajustarTipo(bautizado) {
        var opcion = function (nombre) { return selTipo.querySelector('option[data-tipo="' + nombre + '"]'); };
        var actual = selTipo.selectedOptions[0] ? selTipo.selectedOptions[0].dataset.tipo : undefined;
        var nueva = null;
        if (bautizado && (!actual || TIPOS_BASE.indexOf(actual) !== -1)) nueva = opcion(TIPO_BAUTIZADO);
        if (!bautizado && actual === TIPO_BAUTIZADO) nueva = opcion('ASISTENTE') || opcion('MIEMBRO');
        if (nueva) selTipo.value = nueva.value;
    }

    // Al elegir el tipo: BAUTIZADO marca "Sí"; un tipo base en alguien bautizado vuelve a BAUTIZADO
    selTipo.addEventListener('change', function () {
        var si = document.getElementById('bautizado-si');
        if (selTipo.selectedOptions[0].dataset.tipo === TIPO_BAUTIZADO && !si.checked) {
            si.checked = true;
            si.dispatchEvent(new Event('change'));
        } else if (si.checked && selTipo.value) {
            ajustarTipo(true);
        }
    });
</script>
<script>
    // Muestra la edad al elegir la fecha de nacimiento.
    document.getElementById('fecha_nacimiento').addEventListener('change', function () {
        var texto = document.getElementById('edad-texto');
        if (!this.value) { texto.textContent = ''; return; }
        var nac = new Date(this.value + 'T00:00:00'), hoy = new Date();
        var edad = hoy.getFullYear() - nac.getFullYear();
        var m = hoy.getMonth() - nac.getMonth();
        if (m < 0 || (m === 0 && hoy.getDate() < nac.getDate())) edad--;
        texto.textContent = edad >= 0 ? edad + ' años' : '';
    });
</script>
@endpush
