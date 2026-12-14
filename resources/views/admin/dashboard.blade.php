@extends('layouts.app')

@section('title', 'Panel Administrador - JAAP Kawsay Yaku')

@section('content')
    <div class="card">
        <h1 style="margin-top:0;">Panel de Administración</h1>
        <p style="color:#475569;">
            Bienvenido, <strong>{{ auth()->user()->name }}</strong>. Has iniciado sesión con el rol <code>admin</code>.
        </p>
        <p style="color:#475569;font-size:0.95rem;">
            Estructura base de Fase 1 lista para gestionar socios, medidores, lecturas/planillas, validación de pagos y recibos internos PDF.
        </p>
    </div>
@endsection
