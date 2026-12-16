@extends('layouts.app')

@php($editando = $celula->exists)

@section('title', $editando ? 'Editar célula' : 'Nueva célula')

@section('content')
    <h4 class="fw-bold mb-3">
        <span class="text-muted fw-light">Congregación / <a href="{{ route('celulas.index') }}">Células</a> /</span>
        {{ $editando ? 'Editar ' . $celula->nombre : 'Nueva célula' }}
    </h4>

    <div class="row">
        <div class="col-lg-6">
            <div class="card mb-4">
                <div class="card-body">
                    <form method="POST" action="{{ $editando ? route('celulas.update', $celula) : route('celulas.store') }}">
                        @csrf
                        @if ($editando)
                            @method('PUT')
                        @endif

                        <div class="mb-3">
                            <label class="form-label" for="ministerio_id">Ministerio <span class="text-danger">*</span></label>
                            <select id="ministerio_id" name="ministerio_id" class="form-select @error('ministerio_id') is-invalid @enderror" required>
                                <option value="">— Seleccionar —</option>
                                @foreach ($ministerios as $m)
                                    <option value="{{ $m->id }}" @selected(old('ministerio_id', $celula->ministerio_id) == $m->id)>
                                        {{ $m->nombre }}{{ $m->descripcion ? ' — ' . $m->descripcion : '' }}{{ $m->estado ? '' : ' (inactivo)' }}
                                    </option>
                                @endforeach
                            </select>
                            @error('ministerio_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>

                        <div class="row">
                            <div class="col-md-4 mb-3">
                                <label class="form-label" for="codigo">Código</label>
                                <input type="text" id="codigo" class="form-control bg-lighter" readonly tabindex="-1"
                                       value="{{ $editando ? $celula->codigo : 'Automático' }}">
                                <div class="form-text">
                                    {{ $editando ? 'No se puede cambiar.' : 'Se genera al guardar (ej.: JAC-01).' }}
                                </div>
                            </div>
                            <div class="col-md-8 mb-3">
                                <label class="form-label" for="nombre">Nombre <span class="text-danger">*</span></label>
                                <input type="text" id="nombre" name="nombre" maxlength="100"
                                       class="form-control @error('nombre') is-invalid @enderror"
                                       value="{{ old('nombre', $celula->nombre) }}" placeholder="Ej.: Célula Esperanza" required>
                                @error('nombre')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                        </div>

                        <div class="mb-4">
                            <label class="form-label" for="estado">Estado</label>
                            <select id="estado" name="estado" class="form-select">
                                <option value="1" @selected(old('estado', $celula->estado) == 1)>Activa</option>
                                <option value="0" @selected(old('estado', $celula->estado) == 0)>Inactiva</option>
                            </select>
                            <div class="form-text">Las células inactivas no aparecen como destino al trasladar integrantes.</div>
                        </div>

                        <div class="d-flex gap-2">
                            <button type="submit" class="btn btn-primary"><i class="bx bx-save me-1"></i> Guardar</button>
                            <a href="{{ $editando ? route('celulas.show', $celula) : route('celulas.index') }}" class="btn btn-outline-secondary">Cancelar</a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
@endsection
