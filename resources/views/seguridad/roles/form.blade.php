@extends('layouts.app')

@php($editando = $rol->exists)

@section('title', $editando ? 'Editar rol' : 'Nuevo rol')

@section('content')
    <h4 class="fw-bold mb-3">
        <span class="text-muted fw-light">Seguridad / <a href="{{ route('roles.index') }}">Roles</a> /</span>
        {{ $editando ? 'Editar ' . $rol->nombre : 'Nuevo rol' }}
    </h4>

    <form method="POST" action="{{ $editando ? route('roles.update', $rol) : route('roles.store') }}">
        @csrf
        @if ($editando)
            @method('PUT')
        @endif

        <div class="row">
            <div class="col-lg-4 mb-4">
                <div class="card">
                    <h5 class="card-header">Datos del rol</h5>
                    <div class="card-body">
                        <div class="mb-3">
                            <label class="form-label" for="nombre">Nombre</label>
                            <input type="text" id="nombre" name="nombre" maxlength="80"
                                   class="form-control text-uppercase @error('nombre') is-invalid @enderror"
                                   value="{{ old('nombre', $rol->nombre) }}"
                                   @disabled($rol->esAdministrador()) required>
                            @error('nombre')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>

                        <div class="mb-3">
                            <label class="form-label" for="descripcion">Descripción</label>
                            <textarea id="descripcion" name="descripcion" rows="3" maxlength="250"
                                      class="form-control @error('descripcion') is-invalid @enderror">{{ old('descripcion', $rol->descripcion) }}</textarea>
                            @error('descripcion')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>

                        <div class="mb-3">
                            <label class="form-label" for="estado">Estado</label>
                            <select id="estado" name="estado" class="form-select" @disabled($rol->esAdministrador())>
                                <option value="1" @selected(old('estado', $rol->estado) == 1)>Activo</option>
                                <option value="0" @selected(old('estado', $rol->estado) == 0)>Inactivo</option>
                            </select>
                        </div>

                        @if ($rol->esAdministrador())
                            {{-- Los campos deshabilitados no se envían --}}
                            <input type="hidden" name="nombre" value="{{ $rol->nombre }}">
                            <input type="hidden" name="estado" value="1">
                            <div class="alert alert-primary mb-0 small">
                                El rol ADMINISTRADOR tiene acceso a todo el sistema, aunque no tenga permisos marcados.
                            </div>
                        @endif
                    </div>
                </div>
            </div>

            <div class="col-lg-8 mb-4">
                <div class="card">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h5 class="mb-0">Permisos</h5>
                        <div>
                            <button type="button" class="btn btn-sm btn-outline-primary" data-marcar="todos">Marcar todos</button>
                            <button type="button" class="btn btn-sm btn-outline-secondary" data-marcar="ninguno">Quitar todos</button>
                        </div>
                    </div>
                    <div class="card-body">
                        @php($marcados = collect(old('permisos', $asignados))->map(fn ($id) => (int) $id)->all())

                        @forelse ($permisosPorModulo as $modulo => $permisos)
                            <div class="border rounded p-3 mb-3">
                                <div class="d-flex justify-content-between align-items-center mb-2">
                                    <strong>{{ $modulo }}</strong>
                                    <div class="form-check mb-0">
                                        <input class="form-check-input marcar-modulo" type="checkbox" id="mod-{{ $loop->index }}">
                                        <label class="form-check-label small" for="mod-{{ $loop->index }}">Todo el módulo</label>
                                    </div>
                                </div>
                                <div class="row">
                                    @foreach ($permisos as $permiso)
                                        <div class="col-sm-6 col-md-3">
                                            <div class="form-check">
                                                <input class="form-check-input permiso" type="checkbox" name="permisos[]"
                                                       value="{{ $permiso->id }}" id="permiso-{{ $permiso->id }}"
                                                       @checked(in_array($permiso->id, $marcados))>
                                                <label class="form-check-label {{ $permiso->estado ? '' : 'text-muted text-decoration-line-through' }}"
                                                       for="permiso-{{ $permiso->id }}" title="{{ $permiso->codigo }}">
                                                    {{ \Illuminate\Support\Str::of($permiso->nombre)->before(' ' . $modulo)->trim() ?: $permiso->nombre }}
                                                </label>
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        @empty
                            <p class="text-muted mb-0">No hay permisos registrados.</p>
                        @endforelse
                    </div>
                </div>
            </div>
        </div>

        <div class="d-flex gap-2">
            <button type="submit" class="btn btn-primary"><i class="bx bx-save me-1"></i> Guardar</button>
            <a href="{{ route('roles.index') }}" class="btn btn-outline-secondary">Cancelar</a>
        </div>
    </form>
@endsection

@push('scripts')
<script>
    document.querySelectorAll('[data-marcar]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var valor = btn.dataset.marcar === 'todos';
            document.querySelectorAll('.permiso, .marcar-modulo').forEach(function (c) { c.checked = valor; });
        });
    });

    document.querySelectorAll('.marcar-modulo').forEach(function (chk) {
        var grupo = chk.closest('.border');
        var hijos = grupo.querySelectorAll('.permiso');
        chk.checked = hijos.length > 0 && Array.from(hijos).every(function (c) { return c.checked; });
        chk.addEventListener('change', function () {
            hijos.forEach(function (c) { c.checked = chk.checked; });
        });
    });
</script>
@endpush
