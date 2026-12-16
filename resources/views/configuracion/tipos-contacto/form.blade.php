@extends('layouts.app')

@php($editando = $tipo->exists)

@section('title', $editando ? 'Editar tipo de contacto' : 'Nuevo tipo de contacto')

@section('content')
    <h4 class="fw-bold mb-3">
        <span class="text-muted fw-light">Configuración / <a href="{{ route('tipos-contacto.index') }}">Tipos de contacto</a> /</span>
        {{ $editando ? 'Editar ' . $tipo->nombre : 'Nuevo tipo' }}
    </h4>

    <div class="row">
        <div class="col-lg-6">
            <div class="card mb-4">
                <div class="card-body">
                    <form method="POST" action="{{ $editando ? route('tipos-contacto.update', $tipo) : route('tipos-contacto.store') }}">
                        @csrf
                        @if ($editando)
                            @method('PUT')
                        @endif

                        <div class="mb-3">
                            <label class="form-label" for="nombre">Nombre</label>
                            <input type="text" id="nombre" name="nombre" maxlength="50"
                                   class="form-control text-uppercase @error('nombre') is-invalid @enderror"
                                   value="{{ old('nombre', $tipo->nombre) }}" placeholder="Ej.: LLAMADA" required autofocus>
                            @error('nombre')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>

                        <div class="mb-3">
                            <label class="form-label" for="descripcion">Descripción</label>
                            <textarea id="descripcion" name="descripcion" rows="2" maxlength="200"
                                      class="form-control @error('descripcion') is-invalid @enderror">{{ old('descripcion', $tipo->descripcion) }}</textarea>
                            @error('descripcion')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>

                        <div class="mb-4">
                            <label class="form-label" for="estado">Estado</label>
                            <select id="estado" name="estado" class="form-select">
                                <option value="1" @selected(old('estado', $tipo->estado) == 1)>Activo</option>
                                <option value="0" @selected(old('estado', $tipo->estado) == 0)>Inactivo</option>
                            </select>
                            <div class="form-text">Los tipos inactivos no aparecen al registrar seguimientos.</div>
                        </div>

                        <div class="d-flex gap-2">
                            <button type="submit" class="btn btn-primary"><i class="bx bx-save me-1"></i> Guardar</button>
                            <a href="{{ route('tipos-contacto.index') }}" class="btn btn-outline-secondary">Cancelar</a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
@endsection
