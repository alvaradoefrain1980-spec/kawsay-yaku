@extends('layouts.admin')

@section('title', 'Cobro en Ventanilla - JAAP Kawsay Yaku')

@section('admin_content')
    <div class="mb-3">
        <h1 class="h4 fw-bold mb-0">Cobro Presencial en Ventanilla (Efectivo)</h1>
        <small class="text-muted">Busca al socio por cédula o medidor, cobra en efectivo y emite el recibo PDF al instante.</small>
    </div>

    @if ($reciboEmitido)
        <div class="alert alert-success border-success shadow-sm d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
            <div>
                <strong><i class="bi bi-receipt-cutoff me-1"></i>Recibo {{ $reciboEmitido->numero_recibo }} listo</strong>
                <div class="small">
                    Socio: {{ $reciboEmitido->pago->planilla->medidor->user->name }} &middot;
                    Período {{ $reciboEmitido->pago->planilla->periodo }} &middot;
                    Total ${{ number_format((float) $reciboEmitido->pago->planilla->valor_total, 2) }}
                </div>
            </div>
            <a href="{{ route('recibos.descargar', $reciboEmitido) }}" class="btn btn-success btn-sm" target="_blank">
                <i class="bi bi-printer me-1"></i>Descargar / Imprimir Recibo PDF
            </a>
        </div>
    @endif

    <div class="card border-0 shadow-sm mb-4">
        <div class="card-body">
            <form method="GET" action="{{ route('admin.ventanilla.index') }}" class="row g-2 align-items-center">
                <div class="col-md-9">
                    <input
                        type="text"
                        name="q"
                        class="form-control"
                        value="{{ $busqueda }}"
                        placeholder="Buscar por número de cédula (ej. 1500452105) o medidor (ej. MED-001)"
                        required
                    >
                </div>
                <div class="col-md-3 d-grid">
                    <button type="submit" class="btn btn-ky">
                        <i class="bi bi-search me-1"></i>Buscar Socio
                    </button>
                </div>
            </form>
        </div>
    </div>

    @if ($sinResultados)
        <div class="alert alert-warning">
            No se encontraron registros para <strong>"{{ $busqueda }}"</strong>.
        </div>
    @endif

    @if ($resultado)
        @php
            $socio = $resultado['socio'];
            $planillas = $resultado['planillas'];
        @endphp
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                <div>
                    <h2 class="h6 fw-bold mb-0">{{ $socio->name }}</h2>
                    <small class="text-muted">C.I. {{ $socio->cedula }} &middot; {{ $socio->direccion_sector }}</small>
                </div>
                <span class="badge bg-light text-dark border">
                    Adeudado: ${{ number_format($resultado['resumen']['total_adeudado'], 2) }}
                </span>
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Período</th>
                            <th>Medidor</th>
                            <th>Consumo</th>
                            <th class="text-end">Valor</th>
                            <th class="text-center">Estado</th>
                            <th class="text-end">Acción Ventanilla</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($planillas as $planilla)
                            <tr>
                                <td class="fw-semibold">{{ $planilla->periodo }}</td>
                                <td>{{ $planilla->medidor->codigo_medidor }}</td>
                                <td>{{ $planilla->consumo_m3 }} m³</td>
                                <td class="text-end fw-bold">${{ number_format((float) $planilla->valor_total, 2) }}</td>
                                <td class="text-center">
                                    <span class="badge {{ $planilla->estado === 'Cancelado' ? 'bg-success' : ($planilla->estado === 'Pendiente' ? 'bg-warning text-dark' : ($planilla->estado === 'Rechazado' ? 'bg-danger' : 'bg-info text-dark')) }}">
                                        {{ $planilla->estado }}
                                    </span>
                                </td>
                                <td class="text-end">
                                    @if (in_array($planilla->estado, ['Pendiente', 'Rechazado'], true))
                                        <form method="POST" action="{{ route('admin.ventanilla.cobrar', $planilla) }}" class="d-inline" onsubmit="return confirm('¿Registrar cobro en EFECTIVO de ${{ number_format((float) $planilla->valor_total, 2) }} para el período {{ $planilla->periodo }}?');">
                                            @csrf
                                            <input type="hidden" name="q" value="{{ $busqueda }}">
                                            <button type="submit" class="btn btn-success btn-sm">
                                                <i class="bi bi-cash me-1"></i>Cobrar en Efectivo
                                            </button>
                                        </form>
                                    @elseif ($planilla->estado === 'Cancelado' && $planilla->pagoAprobado?->recibo)
                                        <a href="{{ route('recibos.descargar', $planilla->pagoAprobado->recibo) }}" class="btn btn-outline-success btn-sm" target="_blank">
                                            <i class="bi bi-file-earmark-pdf me-1"></i>Recibo PDF
                                        </a>
                                    @else
                                        <span class="small text-muted">En verificación</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="text-center py-3 text-muted">El socio no tiene planillas registradas.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    @elseif ($sociosConPendientes->isNotEmpty())
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white py-3">
                <h2 class="h6 mb-0 fw-bold">Socios con Planillas Pendientes</h2>
            </div>
            <div class="list-group list-group-flush">
                @foreach ($sociosConPendientes as $socioPend)
                    <a href="{{ route('admin.ventanilla.index', ['q' => $socioPend->cedula]) }}" class="list-group-item list-group-item-action d-flex justify-content-between align-items-center">
                        <div>
                            <div class="fw-semibold small">{{ $socioPend->name }}</div>
                            <div class="text-muted" style="font-size: 0.78rem;">
                                C.I. {{ $socioPend->cedula }} &middot; Medidores: {{ $socioPend->medidores->pluck('codigo_medidor')->implode(', ') }}
                            </div>
                        </div>
                        <span class="btn btn-outline-success btn-sm">Seleccionar</span>
                    </a>
                @endforeach
            </div>
        </div>
    @endif
@endsection
