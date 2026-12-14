@extends('layouts.app')

@section('title', 'Portal del Socio - JAAP Kawsay Yaku')

@section('content')
    <div class="card">
        <h1 style="margin-top:0;">Portal del Socio</h1>
        <p style="color:#475569;">
            Bienvenido, <strong>{{ auth()->user()->name }}</strong> (Cédula: <code>{{ auth()->user()->cedula }}</code>).
        </p>
        <p style="color:#475569;font-size:0.95rem;">
            Estructura base de Fase 1 lista para consultar medidores, planillas, datos bancarios de la junta, registro de comprobantes de pago y descarga de recibos internos PDF.
        </p>
    </div>
@endsection
