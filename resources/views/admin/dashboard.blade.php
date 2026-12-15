@extends('layouts.admin')

@section('title', 'Panel Administrador - JAAP Kawsay Yaku')

@section('admin_content')
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <div>
            <h1 class="h4 fw-bold mb-0">Panel de Control Administrativo</h1>
            <small class="text-muted">Resumen financiero y operativo — {{ now()->translatedFormat('F Y') }}</small>
        </div>
        <div class="d-flex gap-2">
            <a href="{{ route('admin.ventanilla.index') }}" class="btn btn-ky btn-sm">
                <i class="bi bi-cash-coin me-1"></i>Cobro en Ventanilla
            </a>
            <a href="{{ route('admin.planillas.create') }}" class="btn btn-outline-success btn-sm">
                <i class="bi bi-plus-lg me-1"></i>Emitir Planilla
            </a>
        </div>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-sm-6 col-xl-3">
            <div class="card border-0 shadow-sm h-100 border-start border-4 border-success">
                <div class="card-body">
                    <div class="small text-muted">Recaudado este mes</div>
                    <div class="fs-3 fw-bold text-success">${{ number_format($totalRecaudadoMes, 2) }}</div>
                    <div class="small text-muted">Pagos aprobados</div>
                </div>
            </div>
        </div>

        <div class="col-sm-6 col-xl-3">
            <div class="card border-0 shadow-sm h-100 border-start border-4 border-warning">
                <div class="card-body">
                    <div class="small text-muted">Pendiente de cobro</div>
                    <div class="fs-3 fw-bold text-warning-emphasis">${{ number_format($totalPendienteCobro, 2) }}</div>
                    <div class="small text-muted">Planillas por recaudar</div>
                </div>
            </div>
        </div>

        <div class="col-sm-6 col-xl-3">
            <div class="card border-0 shadow-sm h-100 border-start border-4 border-info">
                <div class="card-body d-flex flex-column justify-content-between">
                    <div>
                        <div class="small text-muted">En verificación</div>
                        <div class="fs-3 fw-bold text-info-emphasis">{{ $comprobantesEnVerificacion }}</div>
                    </div>
                    <a href="{{ route('admin.pagos.index') }}" class="small fw-semibold text-decoration-none">
                        Ir a validar pagos <i class="bi bi-arrow-right"></i>
                    </a>
                </div>
            </div>
        </div>

        <div class="col-sm-6 col-xl-3">
            <div class="card border-0 shadow-sm h-100 border-start border-4 border-primary">
                <div class="card-body">
                    <div class="small text-muted">Socios / Medidores</div>
                    <div class="fs-3 fw-bold text-primary">{{ $totalSocios }} / {{ $medidoresActivos }}</div>
                    <div class="small text-muted">Medidores activos</div>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-4">
        <div class="col-lg-6">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                    <h2 class="h6 mb-0 fw-bold">Comprobantes por Validar</h2>
                    <a href="{{ route('admin.pagos.index') }}" class="small text-decoration-none">Ver bandeja</a>
                </div>
                <div class="card-body p-0">
                    @if ($ultimosPagosPendientes->isEmpty())
                        <div class="p-4 text-center text-muted small">
                            <i class="bi bi-check-circle fs-4 d-block mb-1 text-success"></i>
                            No hay comprobantes pendientes de revisión.
                        </div>
                    @else
                        <div class="list-group list-group-flush">
                            @foreach ($ultimosPagosPendientes as $pago)
                                <div class="list-group-item d-flex justify-content-between align-items-center">
                                    <div>
                                        <div class="fw-semibold small">{{ $pago->planilla->medidor->user->name }}</div>
                                        <div class="text-muted" style="font-size: 0.78rem;">
                                            {{ $pago->planilla->medidor->codigo_medidor }} &middot; Período {{ $pago->planilla->periodo }} &middot; Ref: {{ $pago->numero_referencia }}
                                        </div>
                                    </div>
                                    <span class="badge bg-info text-dark">${{ number_format((float) $pago->planilla->valor_total, 2) }}</span>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>
            </div>
        </div>

        <div class="col-lg-6">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                    <h2 class="h6 mb-0 fw-bold">Últimos Recibos Emitidos</h2>
                    <a href="{{ route('admin.pagos.index', ['estado' => 'Aprobado']) }}" class="small text-decoration-none">Ver historial</a>
                </div>
                <div class="card-body p-0">
                    @if ($ultimosRecibos->isEmpty())
                        <div class="p-4 text-center text-muted small">Aún no hay recibos emitidos.</div>
                    @else
                        <div class="list-group list-group-flush">
                            @foreach ($ultimosRecibos as $pago)
                                <div class="list-group-item d-flex justify-content-between align-items-center">
                                    <div>
                                        <div class="fw-semibold small">{{ $pago->recibo?->numero_recibo ?? 'Sin folio' }} — {{ $pago->planilla->medidor->user->name }}</div>
                                        <div class="text-muted" style="font-size: 0.78rem;">
                                            {{ $pago->metodo_pago }} &middot; {{ $pago->fecha_pago?->format('d/m/Y H:i') }}
                                        </div>
                                    </div>
                                    @if ($pago->recibo)
                                        <a href="{{ route('recibos.descargar', $pago->recibo) }}" class="btn btn-outline-success btn-sm">
                                            <i class="bi bi-file-earmark-pdf"></i>
                                        </a>
                                    @endif
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
@endsection
