{{-- Página pública del censo: sin menú ni sesión --}}
<!DOCTYPE html>
<html lang="es" class="light-style" dir="ltr" data-theme="theme-default" data-assets-path="{{ asset('assets') }}/">
<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>{{ \App\Models\CensoRegistro::NOMBRE }} | {{ config('app.name') }}</title>
    <link rel="icon" type="image/png" href="{{ asset('assets/img/logo/favicon-rj.png') }}" />
    <link rel="preconnect" href="https://fonts.googleapis.com" />
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
    <link href="https://fonts.googleapis.com/css2?family=Public+Sans:wght@400;500;600;700&display=swap" rel="stylesheet" />
    <link rel="stylesheet" href="{{ asset('assets/vendor/fonts/boxicons.css') }}" />
    <link rel="stylesheet" href="{{ asset('assets/vendor/css/core.css') }}" />
    <link rel="stylesheet" href="{{ asset('assets/vendor/css/theme-default.css') }}" />
    <style>
        .censo { max-width: 820px; margin: 0 auto; padding: 1.5rem 1rem 3rem; }
        .censo-logo { display: block; height: 64px; width: auto; margin: 0 auto 1.5rem; }
        .censo .form-control, .censo .form-select { font-size: 1rem; } /* evita el zoom automático del iPhone */
        .censo-trampa { position: absolute; left: -9999px; }
    </style>
</head>
<body>
    <main class="censo">
        <img src="{{ asset('assets/img/logo/logorj-menu.png') }}" alt="Red Juvenil San Felipe" class="censo-logo">
        <div class="card">
            <div class="card-body p-4">
                @yield('content')
            </div>
        </div>
    </main>
</body>
</html>
