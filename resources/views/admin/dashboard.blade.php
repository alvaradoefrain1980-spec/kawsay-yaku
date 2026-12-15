@extends('layouts.app')

@section('title', 'Panel Administrador - JAAP Kawsay Yaku')

@section('content')
    <div class="card border-0 shadow-sm">
        <div class="card-body p-4">
            <h1 class="h4 fw-bold mb-2">Panel de Administración</h1>
            <p class="text-muted mb-2">
                Bienvenido, <strong>{{ auth()->user()->name }}</strong>. Has iniciado sesión con el rol <code>admin</code>.
            </p>
            <p class="text-muted small mb-0">
                Estructura base lista para gestionar socios, medidores, lecturas/planillas, validación de pagos y recibos internos PDF en la siguiente fase.
            </p>
        </div>
    </div>
@endsection
