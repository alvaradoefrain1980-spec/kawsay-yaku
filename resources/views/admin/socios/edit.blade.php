@extends('layouts.admin')

@section('title', 'Editar Socio y Medidores - JAAP Kawsay Yaku')

@section('admin_content')
    <div class="d-flex justify-content-between align-items-center mb-3">
        <div>
            <h1 class="h4 fw-bold mb-0">{{ $socio->name }}</h1>
            <small class="text-muted">Editar datos del socio y administrar sus medidores.</small>
        </div>
        <a href="{{ route('admin.socios.index') }}" class="btn btn-outline-secondary btn-sm">Volver</a>
    </div>

    @if ($errors->any())
        <div class="alert alert-danger small">
            <ul class="mb-0 ps-3">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="card border-0 shadow-sm mb-4">
        <div class="card-header bg-white py-3">
            <h2 class="h6 mb-0 fw-bold">Datos del Socio</h2>
        </div>
        <div class="card-body">
            <form method="POST" action="{{ route('admin.socios.update', $socio) }}">
                @csrf
                @method('PUT')
                <div class="row g-3">
                    <div class="col-md-6">
                        <label for="name" class="form-label fw-semibold">Nombres y Apellidos *</label>
                        <input id="name" type="text" name="name" class="form-control" value="{{ old('name', $socio->name) }}" required>
                    </div>
                    <div class="col-md-6">
                        <label for="cedula" class="form-label fw-semibold">Cédula *</label>
                        <input id="cedula" type="text" name="cedula" class="form-control" maxlength="10" value="{{ old('cedula', $socio->cedula) }}" required>
                    </div>
                    <div class="col-md-6">
                        <label for="email" class="form-label fw-semibold">Correo electrónico</label>
                        <input id="email" type="email" name="email" class="form-control" value="{{ old('email', $socio->email) }}">
                    </div>
                    <div class="col-md-6">
                        <label for="telefono" class="form-label fw-semibold">Teléfono *</label>
                        <input id="telefono" type="text" name="telefono" class="form-control" value="{{ old('telefono', $socio->telefono) }}" required>
                    </div>
                    <div class="col-md-8">
                        <label for="direccion_sector" class="form-label fw-semibold">Sector / Dirección *</label>
                        <input id="direccion_sector" type="text" name="direccion_sector" class="form-control" value="{{ old('direccion_sector', $socio->direccion_sector) }}" required>
                    </div>
                    <div class="col-md-4">
                        <label for="password" class="form-label fw-semibold">Nueva contraseña (opcional)</label>
                        <input id="password" type="password" name="password" class="form-control" placeholder="Dejar vacío para mantener">
                    </div>
                </div>
                <div class="mt-3 text-end">
                    <button type="submit" class="btn btn-ky btn-sm">Guardar cambios del socio</button>
                </div>
            </form>
        </div>
    </div>

    <div class="card border-0 shadow-sm mb-4">
        <div class="card-header bg-white py-3">
            <h2 class="h6 mb-0 fw-bold">Medidores Asignados</h2>
        </div>
        <div class="card-body">
            @foreach ($socio->medidores as $medidor)
                <form method="POST" action="{{ route('admin.medidores.update', $medidor) }}" class="row g-2 align-items-end border-bottom pb-3 mb-3">
                    @csrf
                    @method('PUT')
                    <div class="col-md-3">
                        <label class="form-label small fw-semibold">Código Medidor</label>
                        <input type="text" name="codigo_medidor" class="form-control form-control-sm" value="{{ $medidor->codigo_medidor }}" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Número de Serie</label>
                        <input type="text" name="numero_serie" class="form-control form-control-sm" value="{{ $medidor->numero_serie }}" required>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small fw-semibold">Estado</label>
                        <select name="estado" class="form-select form-select-sm">
                            <option value="activo" {{ $medidor->estado === 'activo' ? 'selected' : '' }}>Activo</option>
                            <option value="suspendido" {{ $medidor->estado === 'suspendido' ? 'selected' : '' }}>Suspendido</option>
                        </select>
                    </div>
                    <div class="col-md-2 d-grid">
                        <button type="submit" class="btn btn-outline-primary btn-sm">Actualizar</button>
                    </div>
                </form>
            @endforeach

            <h3 class="h6 fw-bold text-success mt-2">Asignar Nuevo Medidor</h3>
            <form method="POST" action="{{ route('admin.socios.medidores.store', $socio) }}" class="row g-2 align-items-end">
                @csrf
                <div class="col-md-3">
                    <label class="form-label small fw-semibold">Código *</label>
                    <input type="text" name="codigo_medidor" class="form-control form-control-sm" placeholder="Ej. MED-006" required>
                </div>
                <div class="col-md-4">
                    <label class="form-label small fw-semibold">Número de Serie *</label>
                    <input type="text" name="numero_serie" class="form-control form-control-sm" placeholder="Ej. KY-2026-0006" required>
                </div>
                <div class="col-md-3">
                    <label class="form-label small fw-semibold">Estado</label>
                    <select name="estado" class="form-select form-select-sm">
                        <option value="activo">Activo</option>
                        <option value="suspendido">Suspendido</option>
                    </select>
                </div>
                <div class="col-md-2 d-grid">
                    <button type="submit" class="btn btn-success btn-sm">Agregar</button>
                </div>
            </form>
        </div>
    </div>
@endsection
