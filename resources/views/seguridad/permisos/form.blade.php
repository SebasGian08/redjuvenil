@extends('layouts.app')

@php($editando = $permiso->exists)

@section('title', $editando ? 'Editar permiso' : 'Nuevo permiso')

@section('content')
    <h4 class="fw-bold mb-3">
        <span class="text-muted fw-light">Seguridad / <a href="{{ route('permisos.index') }}">Permisos</a> /</span>
        {{ $editando ? 'Editar ' . $permiso->codigo : 'Nuevo permiso' }}
    </h4>

    <div class="row">
        <div class="col-lg-7">
            <div class="card mb-4">
                <div class="card-body">
                    <form method="POST" action="{{ $editando ? route('permisos.update', $permiso) : route('permisos.store') }}">
                        @csrf
                        @if ($editando)
                            @method('PUT')
                        @endif

                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label" for="modulo">Módulo</label>
                                <input type="text" id="modulo" name="modulo" list="lista-modulos" maxlength="80"
                                       class="form-control @error('modulo') is-invalid @enderror"
                                       value="{{ old('modulo', $permiso->modulo) }}" placeholder="Ej.: Células" required>
                                <datalist id="lista-modulos">
                                    @foreach ($modulos as $m)
                                        <option value="{{ $m }}">
                                    @endforeach
                                </datalist>
                                @error('modulo')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>

                            <div class="col-md-6 mb-3">
                                <label class="form-label" for="codigo">Código</label>
                                <input type="text" id="codigo" name="codigo" maxlength="100"
                                       class="form-control @error('codigo') is-invalid @enderror"
                                       value="{{ old('codigo', $permiso->codigo) }}" placeholder="Ej.: celulas.ver" required>
                                <div class="form-text">Formato <code>modulo.accion</code>. Es el que se usa en el código.</div>
                                @error('codigo')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label" for="nombre">Nombre</label>
                            <input type="text" id="nombre" name="nombre" maxlength="100"
                                   class="form-control @error('nombre') is-invalid @enderror"
                                   value="{{ old('nombre', $permiso->nombre) }}" placeholder="Ej.: Ver Células" required>
                            @error('nombre')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>

                        <div class="mb-3">
                            <label class="form-label" for="descripcion">Descripción</label>
                            <textarea id="descripcion" name="descripcion" rows="2" maxlength="250"
                                      class="form-control @error('descripcion') is-invalid @enderror">{{ old('descripcion', $permiso->descripcion) }}</textarea>
                            @error('descripcion')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>

                        <div class="mb-4">
                            <label class="form-label" for="estado">Estado</label>
                            <select id="estado" name="estado" class="form-select">
                                <option value="1" @selected(old('estado', $permiso->estado) == 1)>Activo</option>
                                <option value="0" @selected(old('estado', $permiso->estado) == 0)>Inactivo</option>
                            </select>
                        </div>

                        <div class="d-flex gap-2">
                            <button type="submit" class="btn btn-primary"><i class="bx bx-save me-1"></i> Guardar</button>
                            <a href="{{ route('permisos.index') }}" class="btn btn-outline-secondary">Cancelar</a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
@endsection
