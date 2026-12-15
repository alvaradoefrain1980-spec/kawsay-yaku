@extends('layouts.admin')

@section('title', 'Nuevo Socio - JAAP Kawsay Yaku')

@section('admin_content')
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h1 class="h4 fw-bold mb-0">Registrar Nuevo Socio</h1>
        <a href="{{ route('admin.socios.index') }}" class="btn btn-outline-secondary btn-sm">Volver</a>
    </div>

    <div class="card border-0 shadow-sm">
        <div class="card-body p-4">
            @if ($errors->any())
                <div class="alert alert-danger small">
                    <ul class="mb-0 ps-3">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form method="POST" action="{{ route('admin.socios.store') }}">
                @csrf

                <div class="row g-3">
                    <div class="col-md-6">
                        <label for="name" class="form-label fw-semibold">Nombres y Apellidos *</label>
                        <input id="name" type="text" name="name" class="form-control" value="{{ old('name') }}" required>
                    </div>
                    <div class="col-md-6">
                        <label for="cedula" class="form-label fw-semibold">Cédula (10 dígitos) *</label>
                        <input id="cedula" type="text" name="cedula" class="form-control" maxlength="10" value="{{ old('cedula') }}" required>
                    </div>
                    <div class="col-md-6">
                        <label for="email" class="form-label fw-semibold">Correo electrónico (opcional)</label>
                        <input id="email" type="email" name="email" class="form-control" value="{{ old('email') }}">
                    </div>
                    <div class="col-md-6">
                        <label for="telefono" class="form-label fw-semibold">Teléfono / Celular *</label>
                        <input id="telefono" type="text" name="telefono" class="form-control" value="{{ old('telefono') }}" required>
                    </div>
                    <div class="col-md-8">
                        <label for="direccion_sector" class="form-label fw-semibold">Sector / Dirección en San Juan de Muyuna *</label>
                        <input id="direccion_sector" type="text" name="direccion_sector" class="form-control" value="{{ old('direccion_sector') }}" required>
                    </div>
                    <div class="col-md-4">
                        <label for="password" class="form-label fw-semibold">Contraseña inicial (opcional)</label>
                        <input id="password" type="password" name="password" class="form-control" placeholder="Por defecto: su cédula">
                    </div>

                    <div class="col-12"><hr class="my-1"></div>
                    <div class="col-12"><h2 class="h6 fw-bold text-success mb-0">Asignar Medidor Inicial (Opcional)</h2></div>

                    <div class="col-md-4">
                        <label for="codigo_medidor" class="form-label fw-semibold">Código de medidor</label>
                        <input id="codigo_medidor" type="text" name="codigo_medidor" class="form-control" value="{{ old('codigo_medidor') }}" placeholder="Ej. MED-006">
                    </div>
                    <div class="col-md-4">
                        <label for="numero_serie" class="form-label fw-semibold">Número de serie</label>
                        <input id="numero_serie" type="text" name="numero_serie" class="form-control" value="{{ old('numero_serie') }}" placeholder="Ej. KY-2026-0006">
                    </div>
                    <div class="col-md-4">
                        <label for="estado_medidor" class="form-label fw-semibold">Estado</label>
                        <select id="estado_medidor" name="estado_medidor" class="form-select">
                            <option value="activo" {{ old('estado_medidor', 'activo') === 'activo' ? 'selected' : '' }}>Activo</option>
                            <option value="suspendido" {{ old('estado_medidor') === 'suspendido' ? 'selected' : '' }}>Suspendido</option>
                        </select>
                    </div>
                </div>

                <div class="mt-4 text-end">
                    <button type="submit" class="btn btn-ky">
                        <i class="bi bi-save me-1"></i>Registrar Socio
                    </button>
                </div>
            </form>
        </div>
    </div>
@endsection
