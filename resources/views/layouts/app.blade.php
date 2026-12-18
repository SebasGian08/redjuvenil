<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}"
      class="light-style layout-menu-fixed"
      dir="ltr"
      data-theme="theme-default"
      data-assets-path="{{ asset('assets') }}/"
      data-template="vertical-menu-template-free">
<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=no, minimum-scale=1.0, maximum-scale=1.0" />
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>@yield('title', 'Inicio') | {{ config('app.name') }}</title>

    <link rel="icon" type="image/png" href="{{ asset('assets/img/logo/favicon-rj.png') }}" />

    {{-- Fuentes --}}
    <link rel="preconnect" href="https://fonts.googleapis.com" />
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
    <link href="https://fonts.googleapis.com/css2?family=Public+Sans:ital,wght@0,300;0,400;0,500;0,600;0,700;1,300;1,400;1,500;1,600;1,700&display=swap" rel="stylesheet" />

    {{-- Iconos --}}
    <link rel="stylesheet" href="{{ asset('assets/vendor/fonts/boxicons.css') }}" />

    {{-- Core CSS --}}
    <link rel="stylesheet" href="{{ asset('assets/vendor/css/core.css') }}" class="template-customizer-core-css" />
    <link rel="stylesheet" href="{{ asset('assets/vendor/css/theme-default.css') }}" class="template-customizer-theme-css" />
    <link rel="stylesheet" href="{{ asset('assets/css/demo.css') }}" />
    <link rel="stylesheet" href="{{ asset('assets/css/menu-mini.css') }}" />
    <link rel="stylesheet" href="{{ asset('assets/css/select-buscador.css') }}" />
    {{-- Menú contraído en PC: se aplica antes de pintar para evitar parpadeo --}}
    <script>try { if (localStorage.getItem('menuMini') === '1') document.documentElement.classList.add('menu-mini'); } catch (e) {}</script>

    {{-- Vendors CSS --}}
    <link rel="stylesheet" href="{{ asset('assets/vendor/libs/perfect-scrollbar/perfect-scrollbar.css') }}" />

    @stack('styles')

    {{-- Helpers y config del tema (deben ir en el head) --}}
    <script src="{{ asset('assets/vendor/js/helpers.js') }}"></script>
    <script src="{{ asset('assets/js/config.js') }}"></script>
</head>

<body>
    <div class="layout-wrapper layout-content-navbar">
        <div class="layout-container">

            @include('partials.sidebar')

            <div class="layout-page">

                @include('partials.header')

                <div class="content-wrapper">
                    <div class="container-xxl flex-grow-1 container-p-y">
                        @include('partials.alertas')

                        @yield('content')
                    </div>

                    @include('partials.footer')

                    <div class="content-backdrop fade"></div>
                </div>
            </div>
        </div>

        <div class="layout-overlay layout-menu-toggle"></div>
    </div>

    {{-- Core JS --}}
    <script src="{{ asset('assets/vendor/libs/jquery/jquery.js') }}"></script>
    <script src="{{ asset('assets/vendor/libs/popper/popper.js') }}"></script>
    <script src="{{ asset('assets/vendor/js/bootstrap.js') }}"></script>
    <script src="{{ asset('assets/vendor/libs/perfect-scrollbar/perfect-scrollbar.js') }}"></script>
    <script src="{{ asset('assets/vendor/js/menu.js') }}"></script>

    {{-- Main JS --}}
    <script src="{{ asset('assets/js/main.js') }}"></script>
    <script src="{{ asset('assets/js/select-buscador.js') }}"></script>

    <script>
        document.querySelectorAll('.btn-menu-mini').forEach(function (btn) {
            btn.addEventListener('click', function () {
                var mini = document.documentElement.classList.toggle('menu-mini');
                try { localStorage.setItem('menuMini', mini ? '1' : '0'); } catch (e) {}
                btn.blur();
                if (mini) { // que no quede desplegado por el hover tras el clic
                    var menu = document.getElementById('layout-menu');
                    menu.style.pointerEvents = 'none';
                    setTimeout(function () { menu.style.pointerEvents = ''; }, 400);
                }
            });
        });
    </script>

    @stack('scripts')
</body>
</html>
