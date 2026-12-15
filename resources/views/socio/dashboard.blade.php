@extends('layouts.app')

@section('title', 'Portal del Socio - JAAP Kawsay Yaku')

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <div>
            <h1 class="h4 fw-bold mb-0">Portal del Socio</h1>
            <p class="text-muted small mb-0">Consulta tus planillas, reporta tus comprobantes y descarga tus recibos PDF.</p>
        </div>
        <a href="{{ route('public.consulta') }}" class="btn btn-outline-secondary btn-sm">
            <i class="bi bi-search me-1"></i>Ir al buscador público
        </a>
    </div>

    @include('partials.planillas-panel', [
        'resultado' => $resultado,
        'origen' => 'socio',
        'busqueda' => '',
    ])
@endsection
