@extends('layouts.app')

@section('title', 'Kawsay Yaku - Consulta y Pago de Agua Potable')

@section('content')
    <div class="card ky-hero-card shadow-sm mb-4">
        <div class="card-body p-4 p-md-5 text-center">
            <div class="d-inline-flex align-items-center gap-2 px-3 py-1 rounded-pill bg-info-subtle text-info-emphasis small fw-semibold mb-3">
                <i class="bi bi-droplet-fill"></i>
                Consulta ciudadana sin contraseña
            </div>
            <h1 class="h3 h2-md fw-bold mb-2">Consulta y Pago de Agua Potable</h1>
            <p class="text-muted mb-4 mx-auto" style="max-width: 620px;">
                Ingresa tu <strong>número de cédula</strong> o <strong>código de medidor</strong> para revisar tus planillas,
                reportar pagos por transferencia o depósito y descargar tus recibos internos.
            </p>

            <form method="GET" action="{{ route('public.consulta') }}" class="mx-auto" style="max-width: 640px;">
                <div class="input-group input-group-lg shadow-sm">
                    <span class="input-group-text bg-white border-end-0 text-muted">
                        <i class="bi bi-search"></i>
                    </span>
                    <input
                        type="text"
                        name="q"
                        class="form-control border-start-0"
                        value="{{ $busqueda }}"
                        placeholder="Ej. MED-001 o cédula 1500452105"
                        aria-label="Número de cédula o código de medidor"
                        required
                    >
                    <button type="submit" class="btn btn-ky px-4 fw-semibold">
                        Consultar
                    </button>
                </div>
            </form>
        </div>
    </div>

    @if ($sinResultados)
        <div class="alert alert-warning shadow-sm" role="alert">
            <i class="bi bi-search me-2"></i>
            No se encontraron registros para <strong>"{{ $busqueda }}"</strong>. Verifica que tu número de cédula (10 dígitos) o código de medidor (ej. <code>MED-001</code>) esté escrito correctamente.
        </div>
    @endif

    @if ($resultado)
        @include('partials.planillas-panel', [
            'resultado' => $resultado,
            'origen' => 'publico',
            'busqueda' => $busqueda,
        ])
    @elseif (! $sinResultados)
        <div class="row g-3 mt-1">
            <div class="col-md-4">
                <div class="card border-0 shadow-sm h-100">
                    <div class="card-body">
                        <div class="text-success fs-4 mb-2"><i class="bi bi-1-circle-fill"></i></div>
                        <h2 class="h6 fw-bold">Consulta al instante</h2>
                        <p class="small text-muted mb-0">
                            Digita tu cédula o código de medidor para conocer tus lecturas, consumo en m³ y valores pendientes sin necesidad de contraseña.
                        </p>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card border-0 shadow-sm h-100">
                    <div class="card-body">
                        <div class="text-primary fs-4 mb-2"><i class="bi bi-2-circle-fill"></i></div>
                        <h2 class="h6 fw-bold">Reporta tu transferencia o depósito</h2>
                        <p class="small text-muted mb-0">
                            Realiza tu transferencia o depósito a la cuenta oficial de la Junta y adjunta la foto o PDF de tu comprobante bancario.
                        </p>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card border-0 shadow-sm h-100">
                    <div class="card-body">
                        <div class="text-success fs-4 mb-2"><i class="bi bi-3-circle-fill"></i></div>
                        <h2 class="h6 fw-bold">Descarga tu recibo interno</h2>
                        <p class="small text-muted mb-0">
                            Una vez verificado el pago por la administración de Kawsay Yaku, podrás descargar tu recibo interno de recaudación en PDF.
                        </p>
                    </div>
                </div>
            </div>
        </div>
    @endif
@endsection
