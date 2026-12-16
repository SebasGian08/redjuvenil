<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}"
      class="light-style customizer-hide"
      dir="ltr"
      data-theme="theme-default"
      data-assets-path="{{ asset('assets') }}/"
      data-template="vertical-menu-template-free">
<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=no, minimum-scale=1.0, maximum-scale=1.0" />
    <title>Iniciar sesión | {{ config('app.name') }}</title>

    <link rel="icon" type="image/png" href="{{ asset('assets/img/logo/favicon-rj.png') }}" />

    <link rel="preconnect" href="https://fonts.googleapis.com" />
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
    <link href="https://fonts.googleapis.com/css2?family=Public+Sans:ital,wght@0,300;0,400;0,500;0,600;0,700;1,300;1,400;1,500;1,600;1,700&display=swap" rel="stylesheet" />

    <link rel="stylesheet" href="{{ asset('assets/vendor/fonts/boxicons.css') }}" />
    <link rel="stylesheet" href="{{ asset('assets/vendor/css/core.css') }}" class="template-customizer-core-css" />
    <link rel="stylesheet" href="{{ asset('assets/vendor/css/theme-default.css') }}" class="template-customizer-theme-css" />
    <link rel="stylesheet" href="{{ asset('assets/css/demo.css') }}" />

    <style>
        .login-wrapper {
            min-height: 100vh;
            display: flex;
        }

        /* Lado izquierdo: foto del grupo */
        .login-cover {
            flex: 1 1 60%;
            position: relative;
            background: url('{{ asset('assets/img/backgrounds/fondologin.jpg') }}') center / cover no-repeat;
        }
        .login-cover::after {
            content: '';
            position: absolute;
            inset: 0;
            background: linear-gradient(135deg, rgba(105, 108, 255, .80) 0%, rgba(35, 36, 90, .55) 100%);
        }
        .login-cover-text {
            position: absolute;
            left: 3rem;
            right: 3rem;
            bottom: 3rem;
            z-index: 1;
            color: #fff;
        }
        .login-cover-text h2 {
            color: #fff;
            font-weight: 700;
            margin-bottom: .5rem;
        }
        .login-cover-text p {
            font-size: 1.05rem;
            opacity: .9;
            margin: 0;
        }

        /* Lado derecho: formulario */
        .login-panel {
            flex: 0 0 440px;
            max-width: 100%;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 2.5rem;
            background: #fff;
        }
        .login-panel .inner {
            width: 100%;
            max-width: 360px;
        }
        .login-logo {
            display: block;
            height: 70px;
            width: auto;
            margin: 0 auto 2rem;
        }

        /* Pantallas pequeñas: la foto pasa a ser el fondo y el formulario va en una tarjeta */
        @media (max-width: 991.98px) {
            .login-wrapper {
                background: url('{{ asset('assets/img/backgrounds/fondologin.jpg') }}') center / cover no-repeat;
                position: relative;
                align-items: center;
                justify-content: center;
                padding: 1.5rem;
            }
            .login-wrapper::before {
                content: '';
                position: fixed;
                inset: 0;
                background: rgba(105, 108, 255, .70);
            }
            .login-cover { display: none; }
            .login-panel {
                position: relative;
                z-index: 1;
                flex: 0 1 420px;
                border-radius: .75rem;
                box-shadow: 0 .5rem 2rem rgba(0, 0, 0, .25);
            }
        }
    </style>

    <script src="{{ asset('assets/vendor/js/helpers.js') }}"></script>
    <script src="{{ asset('assets/js/config.js') }}"></script>
</head>

<body>
    <div class="login-wrapper">

        <div class="login-cover">
            <div class="login-cover-text">
                <h2>Red Juvenil San Felipe</h2>
                <p>Sistema de gestión de personas, ministerios y células.</p>
            </div>
        </div>

        <div class="login-panel">
            <div class="inner">
                <img src="{{ asset('assets/img/logo/logorj-menu.png') }}" alt="Red Juvenil San Felipe" class="login-logo">

                <h4 class="mb-2">¡Bienvenido! 👋</h4>
                <p class="mb-4">Ingresa tus datos para acceder al sistema.</p>

                @if ($errors->any())
                    <div class="alert alert-danger py-2" role="alert">
                        {{ $errors->first() }}
                    </div>
                @endif

                <form id="formAuthentication" class="mb-3" action="{{ route('login.submit') }}" method="POST">
                    @csrf

                    <div class="mb-3">
                        <label for="usuario" class="form-label">Usuario o correo</label>
                        <input type="text"
                               class="form-control @error('usuario') is-invalid @enderror"
                               id="usuario"
                               name="usuario"
                               value="{{ old('usuario') }}"
                               placeholder="Ingresa tu usuario o correo"
                               autocomplete="username"
                               autofocus
                               required />
                    </div>

                    <div class="mb-4 form-password-toggle">
                        <label class="form-label" for="password">Contraseña</label>
                        <div class="input-group input-group-merge">
                            <input type="password"
                                   id="password"
                                   class="form-control"
                                   name="password"
                                   placeholder="&#xb7;&#xb7;&#xb7;&#xb7;&#xb7;&#xb7;&#xb7;&#xb7;&#xb7;&#xb7;&#xb7;&#xb7;"
                                   autocomplete="current-password"
                                   required />
                            <span class="input-group-text cursor-pointer"><i class="bx bx-hide"></i></span>
                        </div>
                    </div>

                    <button class="btn btn-primary d-grid w-100" type="submit">Ingresar</button>
                </form>

                <p class="text-center text-muted small mt-4 mb-0">&copy; {{ date('Y') }} {{ config('app.name') }}</p>
            </div>
        </div>
    </div>

    <script src="{{ asset('assets/vendor/libs/jquery/jquery.js') }}"></script>
    <script src="{{ asset('assets/vendor/libs/popper/popper.js') }}"></script>
    <script src="{{ asset('assets/vendor/js/bootstrap.js') }}"></script>
    <script src="{{ asset('assets/vendor/js/menu.js') }}"></script>
    <script src="{{ asset('assets/js/main.js') }}"></script>
</body>
</html>
