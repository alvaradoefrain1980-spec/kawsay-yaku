@extends('layouts.app')

@section('content')
    <div class="row g-4">
        <div class="col-lg-3">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white py-3 d-flex align-items-center gap-2">
                    <img src="{{ asset('images/logo-kawsay-yaku.png') }}" alt="Logo JAAP Kawsay Yaku" style="height: 44px; width: 44px; object-fit: cover; border-radius: 50%; background: #fff; padding: 2px;" class="border">
                    <div class="overflow-hidden">
                        <div class="small text-uppercase text-muted fw-bold">Administración</div>
                        <div class="fw-semibold text-truncate">{{ auth()->user()->name }}</div>
                    </div>
                </div>
                <div class="list-group list-group-flush">
                    <a href="{{ route('admin.dashboard') }}" class="list-group-item list-group-item-action d-flex align-items-center justify-content-between {{ request()->routeIs('admin.dashboard') ? 'active bg-success border-success' : '' }}">
                        <span><i class="bi bi-speedometer2 me-2"></i>Dashboard</span>
                    </a>
                    <a href="{{ route('admin.pagos.index') }}" class="list-group-item list-group-item-action d-flex align-items-center justify-content-between {{ request()->routeIs('admin.pagos.*') ? 'active bg-success border-success' : '' }}">
                        <span><i class="bi bi-check2-square me-2"></i>Validar Pagos</span>
                        @if (($pagosEnVerificacionCount ?? 0) > 0)
                            <span class="badge rounded-pill {{ request()->routeIs('admin.pagos.*') ? 'bg-light text-dark' : 'bg-danger' }}">
                                {{ $pagosEnVerificacionCount }}
                            </span>
                        @endif
                    </a>
                    <a href="{{ route('admin.planillas.index') }}" class="list-group-item list-group-item-action {{ request()->routeIs('admin.planillas.*') ? 'active bg-success border-success' : '' }}">
                        <i class="bi bi-receipt me-2"></i>Planillas y Lecturas
                    </a>
                    <a href="{{ route('admin.socios.index') }}" class="list-group-item list-group-item-action {{ request()->routeIs('admin.socios.*') ? 'active bg-success border-success' : '' }}">
                        <i class="bi bi-people me-2"></i>Socios y Medidores
                    </a>
                    <a href="{{ route('admin.ventanilla.index') }}" class="list-group-item list-group-item-action {{ request()->routeIs('admin.ventanilla.*') ? 'active bg-success border-success' : '' }}">
                        <i class="bi bi-cash-coin me-2"></i>Cobro en Ventanilla
                    </a>
                    <a href="{{ route('admin.configuracion.edit') }}" class="list-group-item list-group-item-action {{ request()->routeIs('admin.configuracion.*') ? 'active bg-success border-success' : '' }}">
                        <i class="bi bi-gear me-2"></i>Configuración Junta
                    </a>
                </div>
            </div>
        </div>

        <div class="col-lg-9">
            @yield('admin_content')
        </div>
    </div>
@endsection
