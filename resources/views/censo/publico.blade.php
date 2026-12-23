@extends('censo.layout')

@section('content')
    <h1 class="h4 fw-bold mb-1">{{ \App\Models\CensoRegistro::NOMBRE }}</h1>
    <p class="text-muted mb-4">Completa tus datos. Los campos con <span class="text-danger">*</span> son obligatorios.</p>

    @if ($errors->any())
        <div class="alert alert-danger" role="alert">Faltan datos o hay algo por corregir. Revisa los campos marcados.</div>
    @endif

    <form method="POST" action="{{ route('censo.store') }}" id="form-censo">
        @csrf
        <div class="censo-trampa" aria-hidden="true">
            <label for="sitio_web">No llenar</label>
            <input type="text" id="sitio_web" name="sitio_web" tabindex="-1" autocomplete="off">
        </div>

        @include('censo.campos')

        <div class="form-check mt-2 mb-4">
            <input class="form-check-input" type="checkbox" name="acepta" value="1" id="acepta" required @checked(old('acepta'))>
            <label class="form-check-label" for="acepta">
                Autorizo a la Red Juvenil San Felipe a guardar estos datos para uso interno de la iglesia.
                Si la persona es menor de edad, los envía o autoriza su madre, padre o apoderado.
            </label>
            @error('acepta')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
        </div>

        <button type="submit" class="btn btn-primary btn-lg w-100">Enviar</button>
    </form>

    <script>
        // Evita el doble envío (y reactiva el botón si se vuelve con "atrás")
        var boton = document.querySelector('#form-censo button[type="submit"]');
        document.getElementById('form-censo').addEventListener('submit', function () {
            boton.disabled = true;
            boton.textContent = 'Enviando…';
        });
        window.addEventListener('pageshow', function () {
            boton.disabled = false;
            boton.textContent = 'Enviar';
        });
    </script>
@endsection
