@extends('layouts.app')

@php($editando = $usuario->exists)

@section('title', $editando ? 'Editar usuario' : 'Nuevo usuario')

@section('content')
    <h4 class="fw-bold mb-3">
        <span class="text-muted fw-light">Seguridad / <a href="{{ route('usuarios.index') }}">Usuarios</a> /</span>
        {{ $editando ? 'Editar ' . $usuario->username : 'Nuevo usuario' }}
    </h4>

    <form method="POST" action="{{ $editando ? route('usuarios.update', $usuario) : route('usuarios.store') }}" autocomplete="off">
        @csrf
        @if ($editando)
            @method('PUT')
        @endif

        <div class="row">
            <div class="col-lg-7 mb-4">
                <div class="card">
                    <h5 class="card-header">Datos de acceso</h5>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label" for="username">Usuario</label>
                                <input type="text" id="username" name="username" maxlength="60"
                                       class="form-control @error('username') is-invalid @enderror"
                                       value="{{ old('username', $usuario->username) }}" placeholder="Ej.: jperez" required>
                                <div class="form-text">Letras, números, guion y guion bajo.</div>
                                @error('username')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>

                            <div class="col-md-6 mb-3">
                                <label class="form-label" for="email">Correo <span class="text-muted">(opcional)</span></label>
                                <input type="email" id="email" name="email" maxlength="150"
                                       class="form-control @error('email') is-invalid @enderror"
                                       value="{{ old('email', $usuario->email) }}" placeholder="correo@ejemplo.com">
                                @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-6 mb-3 form-password-toggle">
                                <label class="form-label" for="password">
                                    Contraseña
                                    @if ($editando)<span class="text-muted">(dejar vacío para no cambiar)</span>@endif
                                </label>
                                <div class="input-group input-group-merge">
                                    <input type="password" id="password" name="password" autocomplete="new-password"
                                           class="form-control @error('password') is-invalid @enderror" @required(! $editando)>
                                    <span class="input-group-text cursor-pointer"><i class="bx bx-hide"></i></span>
                                </div>
                                <div class="form-text">Mínimo 8 caracteres, con letras y números.</div>
                                @error('password')<div class="text-danger small">{{ $message }}</div>@enderror
                            </div>

                            <div class="col-md-6 mb-3 form-password-toggle">
                                <label class="form-label" for="password_confirmation">Repetir contraseña</label>
                                <div class="input-group input-group-merge">
                                    <input type="password" id="password_confirmation" name="password_confirmation"
                                           autocomplete="new-password" class="form-control" @required(! $editando)>
                                    <span class="input-group-text cursor-pointer"><i class="bx bx-hide"></i></span>
                                </div>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-8 mb-3">
                                <label class="form-label" for="persona_id">Persona vinculada <span class="text-muted">(opcional)</span></label>
                                <select id="persona_id" name="persona_id" class="form-select @error('persona_id') is-invalid @enderror">
                                    <option value="">— Sin persona —</option>
                                    @foreach ($personas as $persona)
                                        <option value="{{ $persona->id }}" @selected(old('persona_id', $usuario->persona_id) == $persona->id)>
                                            {{ $persona->nombre_completo }}
                                        </option>
                                    @endforeach
                                </select>
                                @if ($personas->isEmpty())
                                    <div class="form-text">Aún no hay personas registradas.</div>
                                @endif
                                @error('persona_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>

                            <div class="col-md-4 mb-3">
                                <label class="form-label" for="estado">Estado</label>
                                <select id="estado" name="estado" class="form-select">
                                    <option value="1" @selected(old('estado', $usuario->estado) == 1)>Activo</option>
                                    <option value="0" @selected(old('estado', $usuario->estado) == 0)>Inactivo</option>
                                </select>
                            </div>
                        </div>

                        @if ($editando)
                            <p class="text-muted small mb-0">
                                Último acceso: {{ $usuario->ultimo_acceso?->format('d/m/Y H:i') ?? 'Nunca' }}
                            </p>
                        @endif
                    </div>
                </div>
            </div>

            <div class="col-lg-5 mb-4">
                <div class="card">
                    <h5 class="card-header">Roles</h5>
                    <div class="card-body">
                        @php($marcados = collect(old('roles', $asignados))->map(fn ($id) => (int) $id)->all())

                        @foreach ($roles as $rol)
                            <div class="form-check mb-2">
                                <input class="form-check-input" type="checkbox" name="roles[]" value="{{ $rol->id }}"
                                       id="rol-{{ $rol->id }}" @checked(in_array($rol->id, $marcados))>
                                <label class="form-check-label" for="rol-{{ $rol->id }}">
                                    <strong class="{{ $rol->estado ? '' : 'text-muted' }}">{{ $rol->nombre }}</strong>
                                    @unless ($rol->estado) <span class="badge bg-label-secondary">Inactivo</span> @endunless
                                    <small class="d-block text-muted">{{ $rol->descripcion }}</small>
                                </label>
                            </div>
                        @endforeach
                        @error('roles')<div class="text-danger small">{{ $message }}</div>@enderror
                    </div>
                </div>
            </div>
        </div>

        <div class="d-flex gap-2">
            <button type="submit" class="btn btn-primary"><i class="bx bx-save me-1"></i> Guardar</button>
            <a href="{{ route('usuarios.index') }}" class="btn btn-outline-secondary">Cancelar</a>
        </div>
    </form>
@endsection
