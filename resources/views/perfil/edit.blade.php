@extends('layouts.app')

@section('title', 'Mi perfil')

@php($persona = $usuario->persona)
@php($erroresPassword = $errors->hasAny(['password_actual', 'password']))

@section('content')
    <h4 class="fw-bold mb-3">Mi perfil</h4>

    <div class="row">
        {{-- Tarjeta de resumen --}}
        <div class="col-lg-4 mb-4">
            <div class="card h-100">
                <div class="card-body text-center pt-5">
                    <div class="avatar avatar-xl mx-auto mb-3" style="width:5.5rem;height:5.5rem;">
                        <span class="avatar-initial rounded-circle bg-label-primary fs-2 fw-semibold">{{ $usuario->iniciales }}</span>
                    </div>
                    <h5 class="mb-1">{{ $usuario->nombre_mostrar }}</h5>
                    <p class="text-muted mb-2">{{ '@' . $usuario->username }}</p>
                    @foreach ($usuario->roles as $rol)
                        <span class="badge bg-label-primary">{{ $rol->nombre }}</span>
                    @endforeach
                </div>
                <ul class="list-group list-group-flush">
                    <li class="list-group-item d-flex justify-content-between">
                        <span class="text-muted">Correo</span>
                        <span>{{ $usuario->email ?: '—' }}</span>
                    </li>
                    @if ($persona)
                        <li class="list-group-item d-flex justify-content-between">
                            <span class="text-muted">Tipo de persona</span>
                            <span>{{ $persona->tipo?->nombre ?? '—' }}</span>
                        </li>
                        @if ($persona->fecha_nacimiento)
                            <li class="list-group-item d-flex justify-content-between">
                                <span class="text-muted">Nacimiento</span>
                                <span>{{ $persona->fecha_nacimiento->format('d/m/Y') }} ({{ $persona->edad }} años)</span>
                            </li>
                        @endif
                    @endif
                    <li class="list-group-item d-flex justify-content-between">
                        <span class="text-muted">Último acceso</span>
                        <span>{{ $usuario->ultimo_acceso?->format('d/m/Y H:i') ?? '—' }}</span>
                    </li>
                </ul>
                @unless ($persona)
                    <div class="card-body">
                        <div class="alert alert-info small mb-0">
                            Tu usuario no está vinculado a una persona. Pide a un administrador que lo vincule en Seguridad → Usuarios para ver tu nombre e iniciales.
                        </div>
                    </div>
                @endunless
            </div>
        </div>

        <div class="col-lg-8">
            <ul class="nav nav-pills mb-3" role="tablist">
                <li class="nav-item">
                    <button type="button" class="nav-link {{ $erroresPassword ? '' : 'active' }}" data-bs-toggle="tab" data-bs-target="#tab-datos">
                        <i class="bx bx-user me-1"></i> Mis datos
                    </button>
                </li>
                <li class="nav-item">
                    <button type="button" class="nav-link {{ $erroresPassword ? 'active' : '' }}" data-bs-toggle="tab" data-bs-target="#tab-password">
                        <i class="bx bx-lock-alt me-1"></i> Cambiar contraseña
                    </button>
                </li>
            </ul>

            <div class="tab-content p-0 shadow-none bg-transparent">
                {{-- Datos --}}
                <div class="tab-pane fade {{ $erroresPassword ? '' : 'show active' }}" id="tab-datos">
                    <div class="card">
                        <div class="card-body">
                            <form method="POST" action="{{ route('perfil.update') }}">
                                @csrf
                                @method('PUT')

                                <h6 class="text-muted text-uppercase small mb-3">Cuenta</h6>
                                <div class="row g-3 mb-4">
                                    <div class="col-md-6">
                                        <label class="form-label" for="username">Usuario <span class="text-danger">*</span></label>
                                        <input type="text" id="username" name="username" class="form-control @error('username') is-invalid @enderror"
                                               value="{{ old('username', $usuario->username) }}" required maxlength="60" autocomplete="username">
                                        @error('username')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                        <div class="form-text">Con este nombre inicias sesión.</div>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label" for="email">Correo</label>
                                        <input type="email" id="email" name="email" class="form-control @error('email') is-invalid @enderror"
                                               value="{{ old('email', $usuario->email) }}" maxlength="150" autocomplete="email">
                                        @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                        <div class="form-text">También puedes iniciar sesión con tu correo.</div>
                                    </div>
                                </div>

                                @if ($persona)
                                    <h6 class="text-muted text-uppercase small mb-3">Datos personales</h6>
                                    <div class="row g-3 mb-2">
                                        <div class="col-12">
                                            <label class="form-label">Nombre completo</label>
                                            <input type="text" class="form-control" value="{{ $persona->nombre_completo }}" readonly>
                                            <div class="form-text">Para corregir tu nombre o fechas, pide el cambio a un administrador.</div>
                                        </div>
                                        <div class="col-md-6">
                                            <label class="form-label" for="celular">Celular</label>
                                            <input type="text" id="celular" name="celular" class="form-control @error('celular') is-invalid @enderror"
                                                   value="{{ old('celular', $persona->celular) }}" maxlength="20">
                                            @error('celular')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                        </div>
                                        <div class="col-md-6">
                                            <label class="form-label" for="telefono">Teléfono</label>
                                            <input type="text" id="telefono" name="telefono" class="form-control @error('telefono') is-invalid @enderror"
                                                   value="{{ old('telefono', $persona->telefono) }}" maxlength="20">
                                            @error('telefono')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                        </div>
                                        <div class="col-12">
                                            <label class="form-label" for="direccion">Dirección</label>
                                            <input type="text" id="direccion" name="direccion" class="form-control @error('direccion') is-invalid @enderror"
                                                   value="{{ old('direccion', $persona->direccion) }}" maxlength="255">
                                            @error('direccion')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                        </div>
                                    </div>
                                @endif

                                <div class="mt-4">
                                    <button type="submit" class="btn btn-primary"><i class="bx bx-save me-1"></i> Guardar cambios</button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>

                {{-- Contraseña --}}
                <div class="tab-pane fade {{ $erroresPassword ? 'show active' : '' }}" id="tab-password">
                    <div class="card">
                        <div class="card-body">
                            <form method="POST" action="{{ route('perfil.password') }}" autocomplete="off">
                                @csrf
                                @method('PUT')
                                <div class="row g-3">
                                    <div class="col-md-6">
                                        <label class="form-label" for="password_actual">Contraseña actual <span class="text-danger">*</span></label>
                                        <div class="input-group input-group-merge">
                                            <input type="password" id="password_actual" name="password_actual" required autocomplete="current-password"
                                                   class="form-control @error('password_actual') is-invalid @enderror">
                                            <span class="input-group-text cursor-pointer ver-clave"><i class="bx bx-hide"></i></span>
                                        </div>
                                        @error('password_actual')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                                    </div>
                                    <div class="w-100 m-0"></div>
                                    <div class="col-md-6">
                                        <label class="form-label" for="password">Nueva contraseña <span class="text-danger">*</span></label>
                                        <div class="input-group input-group-merge">
                                            <input type="password" id="password" name="password" required autocomplete="new-password"
                                                   class="form-control @error('password') is-invalid @enderror">
                                            <span class="input-group-text cursor-pointer ver-clave"><i class="bx bx-hide"></i></span>
                                        </div>
                                        @error('password')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label" for="password_confirmation">Repetir nueva contraseña <span class="text-danger">*</span></label>
                                        <div class="input-group input-group-merge">
                                            <input type="password" id="password_confirmation" name="password_confirmation" required autocomplete="new-password" class="form-control">
                                            <span class="input-group-text cursor-pointer ver-clave"><i class="bx bx-hide"></i></span>
                                        </div>
                                    </div>
                                </div>
                                <div class="form-text mt-2">Mínimo 8 caracteres, con letras y números.</div>
                                <div class="mt-4">
                                    <button type="submit" class="btn btn-primary"><i class="bx bx-lock-alt me-1"></i> Cambiar contraseña</button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
<script>
    document.querySelectorAll('.ver-clave').forEach(function (boton) {
        boton.addEventListener('click', function () {
            const input = boton.parentElement.querySelector('input');
            const icono = boton.querySelector('i');
            const oculto = input.type === 'password';
            input.type = oculto ? 'text' : 'password';
            icono.className = oculto ? 'bx bx-show' : 'bx bx-hide';
        });
    });
</script>
@endpush
