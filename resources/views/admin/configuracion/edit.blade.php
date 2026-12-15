@extends('layouts.admin')

@section('title', 'Configuración de la Junta - JAAP Kawsay Yaku')

@section('admin_content')
    <div class="mb-3">
        <h1 class="h4 fw-bold mb-0">Configuración de la Junta "Kawsay Yaku"</h1>
        <small class="text-muted">Estos datos institucionales y bancarios se muestran en el portal público y en los recibos PDF.</small>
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

            <form method="POST" action="{{ route('admin.configuracion.update') }}">
                @csrf
                @method('PUT')

                <div class="row g-3">
                    <div class="col-md-8">
                        <label for="nombre_junta" class="form-label fw-semibold">Nombre de la Junta *</label>
                        <input id="nombre_junta" type="text" name="nombre_junta" class="form-control" value="{{ old('nombre_junta', $junta->nombre_junta) }}" required>
                    </div>
                    <div class="col-md-4">
                        <label for="ruc" class="form-label fw-semibold">RUC (13 dígitos) *</label>
                        <input id="ruc" type="text" name="ruc" class="form-control" maxlength="13" value="{{ old('ruc', $junta->ruc) }}" required>
                    </div>
                    <div class="col-md-8">
                        <label for="direccion" class="form-label fw-semibold">Dirección *</label>
                        <input id="direccion" type="text" name="direccion" class="form-control" value="{{ old('direccion', $junta->direccion) }}" required>
                    </div>
                    <div class="col-md-4">
                        <label for="correo_contacto" class="form-label fw-semibold">Correo de contacto *</label>
                        <input id="correo_contacto" type="email" name="correo_contacto" class="form-control" value="{{ old('correo_contacto', $junta->correo_contacto) }}" required>
                    </div>

                    <div class="col-12"><hr class="my-1"></div>
                    <div class="col-12"><h2 class="h6 fw-bold mb-0 text-success">Datos Bancarios para Transferencias / Depósitos</h2></div>

                    <div class="col-md-4">
                        <label for="banco_nombre" class="form-label fw-semibold">Banco / Cooperativa *</label>
                        <input id="banco_nombre" type="text" name="banco_nombre" class="form-control" value="{{ old('banco_nombre', $junta->banco_nombre) }}" required>
                    </div>
                    <div class="col-md-4">
                        <label for="tipo_cuenta" class="form-label fw-semibold">Tipo de cuenta *</label>
                        <input id="tipo_cuenta" type="text" name="tipo_cuenta" class="form-control" value="{{ old('tipo_cuenta', $junta->tipo_cuenta) }}" required>
                    </div>
                    <div class="col-md-4">
                        <label for="numero_cuenta" class="form-label fw-semibold">Número de cuenta *</label>
                        <input id="numero_cuenta" type="text" name="numero_cuenta" class="form-control" value="{{ old('numero_cuenta', $junta->numero_cuenta) }}" required>
                    </div>
                    <div class="col-12">
                        <label for="titular_cuenta" class="form-label fw-semibold">Titular de la cuenta *</label>
                        <input id="titular_cuenta" type="text" name="titular_cuenta" class="form-control" value="{{ old('titular_cuenta', $junta->titular_cuenta) }}" required>
                    </div>
                </div>

                <div class="mt-4 text-end">
                    <button type="submit" class="btn btn-ky">
                        <i class="bi bi-save me-1"></i>Guardar configuración
                    </button>
                </div>
            </form>
        </div>
    </div>
@endsection
