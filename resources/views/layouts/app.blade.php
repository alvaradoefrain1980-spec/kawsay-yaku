<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="description" content="@yield('meta_description', 'Consulta en línea tus planillas de agua potable, reporta pagos por transferencia o depósito y descarga tus recibos internos de la Junta Administradora de Agua Potable Kawsay Yaku, San Juan de Muyuna, Tena.')">
    <title>@yield('title', 'Kawsay Yaku - Consulta y Pago de Agua Potable')</title>
    <link rel="icon" type="image/png" href="{{ asset('images/logo-kawsay-yaku.png') }}">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <style>
        :root {
            --ky-primary: #0f766e;
            --ky-primary-dark: #115e59;
            --ky-accent: #0284c7;
            --ky-bg: #f1f5f9;
        }
        body {
            background-color: var(--ky-bg);
            color: #0f172a;
            min-height: 100vh;
            display: flex;
            flex-direction: column;
        }
        .ky-navbar {
            background: linear-gradient(135deg, var(--ky-primary) 0%, #0d9488 60%, var(--ky-accent) 100%);
        }
        .ky-hero-card {
            background: linear-gradient(180deg, #ffffff 0%, #f8fafc 100%);
            border: 1px solid #e2e8f0;
        }
        .btn-ky {
            background-color: var(--ky-primary);
            border-color: var(--ky-primary);
            color: #fff;
        }
        .btn-ky:hover, .btn-ky:focus {
            background-color: var(--ky-primary-dark);
            border-color: var(--ky-primary-dark);
            color: #fff;
        }
        .ky-bank-box {
            background-color: #f0fdfa;
            border: 1px solid #99f6e4;
            border-left: 4px solid var(--ky-primary);
        }
        main {
            flex: 1 0 auto;
        }
        footer {
            flex-shrink: 0;
        }
    </style>
    @stack('styles')
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-dark ky-navbar shadow-sm">
        <div class="container">
            <a class="navbar-brand d-flex align-items-center gap-2" href="{{ route('public.consulta') }}">
                <img src="{{ asset('images/logo-kawsay-yaku.png') }}" alt="Logo JAAP Kawsay Yaku" style="height: 44px; width: 44px; object-fit: cover; border-radius: 50%; background: #fff; padding: 2px;">
                <span class="lh-sm">
                    <strong class="d-block fs-6">JAAP Kawsay Yaku</strong>
                    <small class="d-block opacity-75" style="font-size: 0.72rem;">San Juan de Muyuna, Tena</small>
                </span>
            </a>

            <div class="d-flex align-items-center gap-2 ms-auto">
                @guest
                    <a href="{{ route('login') }}" class="btn btn-outline-light btn-sm">
                        <i class="bi bi-person-lock me-1"></i>Acceso Administrativo / Socios
                    </a>
                @else
                    <a href="{{ auth()->user()->isAdmin() ? route('admin.dashboard') : route('socio.dashboard') }}" class="btn btn-light btn-sm text-teal fw-semibold">
                        <i class="bi bi-speedometer2 me-1"></i>{{ auth()->user()->isAdmin() ? 'Panel Admin' : 'Mi Portal' }}
                    </a>
                    <form method="POST" action="{{ route('logout') }}" class="m-0">
                        @csrf
                        <button type="submit" class="btn btn-outline-light btn-sm">
                            <i class="bi bi-box-arrow-right me-1"></i>Salir
                        </button>
                    </form>
                @endguest
            </div>
        </div>
    </nav>

    <main class="py-4">
        <div class="container">
            @if (session('success'))
                <div class="alert alert-success alert-dismissible fade show shadow-sm" role="alert">
                    <i class="bi bi-check-circle-fill me-2"></i>{{ session('success') }}
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Cerrar"></button>
                </div>
            @endif

            @if (session('error'))
                <div class="alert alert-danger alert-dismissible fade show shadow-sm" role="alert">
                    <i class="bi bi-exclamation-triangle-fill me-2"></i>{{ session('error') }}
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Cerrar"></button>
                </div>
            @endif

            @yield('content')
        </div>
    </main>

    <footer class="bg-white border-top py-3 mt-auto">
        <div class="container text-center text-muted small">
            Junta Administradora de Agua Potable "Kawsay Yaku" &middot; San Juan de Muyuna, Tena, Napo, Ecuador
        </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz" crossorigin="anonymous"></script>
    @stack('scripts')
</body>
</html>
