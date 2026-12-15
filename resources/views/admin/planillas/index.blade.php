@extends('layouts.admin')

@section('title', 'Planillas y Lecturas - JAAP Kawsay Yaku')

@section('admin_content')
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <div>
            <h1 class="h4 fw-bold mb-0">Planillas y Lecturas Mensuales</h1>
            <small class="text-muted">Registro manual de lecturas de medidores y emisión de planillas.</small>
        </div>
        <a href="{{ route('admin.planillas.create') }}" class="btn btn-ky btn-sm">
            <i class="bi bi-plus-lg me-1"></i>Emitir Nueva Planilla
        </a>
    </div>

    <div class="card border-0 shadow-sm mb-3">
        <div class="card-body py-2">
            <form method="GET" action="{{ route('admin.planillas.index') }}" class="row g-2 align-items-center">
                <div class="col-md-4">
                    <input type="text" name="q" class="form-control form-control-sm" value="{{ $busqueda }}" placeholder="Socio, cédula o medidor...">
                </div>
                <div class="col-md-3">
                    <input type="text" name="periodo" class="form-control form-control-sm" value="{{ $periodo }}" placeholder="Período (ej. 2026-12)">
                </div>
                <div class="col-md-3">
                    <select name="estado" class="form-select form-select-sm">
                        <option value="">Todos los estados</option>
                        @foreach (['Pendiente', 'En verificación', 'Cancelado', 'Rechazado'] as $est)
                            <option value="{{ $est }}" {{ $estado === $est ? 'selected' : '' }}>{{ $est }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2 d-grid">
                    <button type="submit" class="btn btn-outline-secondary btn-sm">Filtrar</button>
                </div>
            </form>
        </div>
    </div>

    <div class="card border-0 shadow-sm">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Período</th>
                        <th>Medidor</th>
                        <th>Socio</th>
                        <th>Lectura Ant. / Act.</th>
                        <th>Consumo</th>
                        <th class="text-end">Valor</th>
                        <th class="text-center">Estado</th>
                        <th class="text-end">Recibo</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($planillas as $planilla)
                        <tr>
                            <td class="fw-semibold">{{ $planilla->periodo }}</td>
                            <td><span class="badge bg-light text-dark border">{{ $planilla->medidor->codigo_medidor }}</span></td>
                            <td class="small">{{ $planilla->medidor->user->name }}</td>
                            <td class="small">{{ $planilla->lectura_anterior }} / {{ $planilla->lectura_actual }}</td>
                            <td class="small">{{ $planilla->consumo_m3 }} m³</td>
                            <td class="text-end fw-bold">${{ number_format((float) $planilla->valor_total, 2) }}</td>
                            <td class="text-center">
                                <span class="badge {{ $planilla->estado === 'Cancelado' ? 'bg-success' : ($planilla->estado === 'Pendiente' ? 'bg-warning text-dark' : ($planilla->estado === 'Rechazado' ? 'bg-danger' : 'bg-info text-dark')) }}">
                                    {{ $planilla->estado }}
                                </span>
                            </td>
                            <td class="text-end">
                                @if ($planilla->pagoAprobado?->recibo)
                                    <a href="{{ route('recibos.descargar', $planilla->pagoAprobado->recibo) }}" class="btn btn-outline-success btn-sm" target="_blank">
                                        <i class="bi bi-file-earmark-pdf"></i>
                                    </a>
                                @else
                                    <span class="text-muted small">—</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="text-center py-4 text-muted">No hay planillas para mostrar.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($planillas->hasPages())
            <div class="card-footer bg-white">{{ $planillas->links() }}</div>
        @endif
    </div>
@endsection
