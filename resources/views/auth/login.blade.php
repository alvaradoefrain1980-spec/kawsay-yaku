@extends('layouts.app')

@section('title', 'Iniciar sesión - JAAP Kawsay Yaku')

@section('content')
    <div class="card" style="max-width:440px;margin:2rem auto;">
        <h1 style="margin-top:0;font-size:1.35rem;">Ingreso al sistema</h1>
        <p style="color:#475569;font-size:0.9rem;margin-bottom:1.25rem;">
            Accede con tu correo electrónico o número de cédula.
        </p>

        @if ($errors->any())
            <div class="alert-error">
                @foreach ($errors->all() as $error)
                    <div>{{ $error }}</div>
                @endforeach
            </div>
        @endif

        <form method="POST" action="{{ route('login.attempt') }}">
            @csrf

            <div class="form-group">
                <label for="login">Correo electrónico o Cédula</label>
                <input
                    id="login"
                    type="text"
                    name="login"
                    value="{{ old('login') }}"
                    placeholder="ej. admin@kawsayyaku.ec o 1500452101"
                    required
                    autofocus
                >
            </div>

            <div class="form-group">
                <label for="password">Contraseña</label>
                <input
                    id="password"
                    type="password"
                    name="password"
                    required
                >
            </div>

            <div class="form-group" style="display:flex;align-items:center;gap:0.5rem;">
                <input id="remember" type="checkbox" name="remember" {{ old('remember') ? 'checked' : '' }}>
                <label for="remember" style="margin:0;font-weight:400;">Mantener sesión iniciada</label>
            </div>

            <button type="submit" class="btn" style="width:100%;">Ingresar</button>
        </form>
    </div>
@endsection
