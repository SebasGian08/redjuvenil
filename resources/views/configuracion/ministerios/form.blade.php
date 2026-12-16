@extends('layouts.app')

@php($editando = $ministerio->exists)

@section('title', $editando ? 'Editar ministerio' : 'Nuevo ministerio')

@section('content')
    <h4 class="fw-bold mb-3">
        <span class="text-muted fw-light">Configuración / <a href="{{ route('ministerios.index') }}">Ministerios</a> /</span>
        {{ $editando ? 'Editar ' . $ministerio->nombre : 'Nuevo ministerio' }}
    </h4>

    <div class="row">
        <div class="col-lg-6">
            <div class="card mb-4">
                <div class="card-body">
                    <form method="POST" action="{{ $editando ? route('ministerios.update', $ministerio) : route('ministerios.store') }}">
                        @csrf
                        @if ($editando)
                            @method('PUT')
                        @endif

                        <div class="row">
                            <div class="col-md-4 mb-3">
                                <label class="form-label" for="codigo">Código</label>
                                <input type="text" id="codigo" name="codigo" maxlength="20"
                                       class="form-control text-uppercase @error('codigo') is-invalid @enderror"
                                       value="{{ old('codigo', $ministerio->codigo) }}" placeholder="Ej.: JAC" required autofocus>
                                @error('codigo')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>

                            <div class="col-md-8 mb-3">
                                <label class="form-label" for="nombre">Nombre</label>
                                <input type="text" id="nombre" name="nombre" maxlength="100"
                                       class="form-control text-uppercase @error('nombre') is-invalid @enderror"
                                       value="{{ old('nombre', $ministerio->nombre) }}" placeholder="Ej.: JAC" required>
                                @error('nombre')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label" for="descripcion">Descripción</label>
                            <textarea id="descripcion" name="descripcion" rows="2" maxlength="250"
                                      class="form-control @error('descripcion') is-invalid @enderror"
                                      placeholder="Ej.: Ministerio de jóvenes">{{ old('descripcion', $ministerio->descripcion) }}</textarea>
                            @error('descripcion')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>

                        <div class="mb-4">
                            <label class="form-label" for="estado">Estado</label>
                            <select id="estado" name="estado" class="form-select">
                                <option value="1" @selected(old('estado', $ministerio->estado) == 1)>Activo</option>
                                <option value="0" @selected(old('estado', $ministerio->estado) == 0)>Inactivo</option>
                            </select>
                            <div class="form-text">Los ministerios inactivos no aparecen al crear células ni al asignar personas.</div>
                        </div>

                        <div class="d-flex gap-2">
                            <button type="submit" class="btn btn-primary"><i class="bx bx-save me-1"></i> Guardar</button>
                            <a href="{{ route('ministerios.index') }}" class="btn btn-outline-secondary">Cancelar</a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
@endsection
