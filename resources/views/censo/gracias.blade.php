@extends('censo.layout')

@section('content')
    <div class="text-center py-4">
        <i class="bx bx-check-circle text-success" style="font-size: 4rem;"></i>
        <h1 class="h4 fw-bold mt-2">¡Gracias! Recibimos tus datos</h1>
        <p class="text-muted mb-4">No tienes que hacer nada más.</p>
        <a href="{{ route('censo.create') }}" class="btn btn-outline-primary">Registrar a otra persona</a>
    </div>
@endsection
