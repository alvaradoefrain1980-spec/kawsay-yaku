@extends('layouts.app')

@section('title', 'Iniciar sesión - JAAP Kawsay Yaku')

@section('content')
    <div class="row justify-content-center my-3">
        <div class="col-md-6 col-lg-5">
            <div class="card border-0 shadow-sm">
                <div class="card-body p-4">
                    <div class="text-center mb-3">
                        <img src="{{ asset('images/logo-kawsay-yaku.png') }}" alt="Logo JAAP Kawsay Yaku" style="height: 72px; width: 72px; object-fit: cover; border-radius: 50%; background: #fff; padding: 3px;" class="border mb-2">
                        <h1 class="h4 fw-bold mb-1">Acceso Administrativo / Socios</h1>
                        <p class="text-muted small mb-0">
                            Ingresa con tu correo electrónico o número de cédula.
                        </p>
                    </div>

                    @if ($errors->any())
                        <div class="alert alert-danger small">
                            @foreach ($errors->all() as $error)
                                <div>{{ $error }}</div>
                            @endforeach
                        </div>
                    @endif

                    <form method="POST" action="{{ route('login.attempt') }}">
                        @csrf

                        <div class="mb-3">
                            <label for="login" class="form-label fw-semibold">Correo electrónico o Cédula</label>
                            <input
                                id="login"
                                type="text"
                                name="login"
                                class="form-control"
                                value="{{ old('login') }}"
                                placeholder="ej. admin@kawsayyaku.ec o 1500452101"
                                required
                                autofocus
                            >
                        </div>

                        <div class="mb-3">
                            <label for="password" class="form-label fw-semibold">Contraseña</label>
                            <input
                                id="password"
                                type="password"
                                name="password"
                                class="form-control"
                                required
                            >
                        </div>

                        <div class="form-check mb-3">
                            <input id="remember" type="checkbox" class="form-check-input" name="remember" {{ old('remember') ? 'checked' : '' }}>
                            <label for="remember" class="form-check-label small">Mantener sesión iniciada</label>
                        </div>

                        <div class="d-grid">
                            <button type="submit" class="btn btn-ky fw-semibold">
                                <i class="bi bi-box-arrow-in-right me-1"></i>Ingresar
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
@endsection
