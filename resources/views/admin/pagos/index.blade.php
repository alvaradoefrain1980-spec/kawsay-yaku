@extends('layouts.admin')

@section('title', 'Validar Pagos - JAAP Kawsay Yaku')

@section('admin_content')
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <div>
            <h1 class="h4 fw-bold mb-0">Bandeja de Validación de Comprobantes</h1>
            <small class="text-muted">Revisa comprobantes de transferencia/depósito, aprueba y emite recibos PDF automáticos.</small>
        </div>
    </div>

    <ul class="nav nav-pills mb-3 gap-2">
        <li class="nav-item">
            <a class="nav-link {{ $estadoActual === 'En verificación' ? 'active bg-success' : 'bg-white border text-dark' }}" href="{{ route('admin.pagos.index', ['estado' => 'En verificación']) }}">
                En verificación
                <span class="badge {{ $estadoActual === 'En verificación' ? 'bg-light text-dark' : 'bg-danger' }} ms-1">{{ $conteos['en_verificacion'] }}</span>
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link {{ $estadoActual === 'Aprobado' ? 'active bg-success' : 'bg-white border text-dark' }}" href="{{ route('admin.pagos.index', ['estado' => 'Aprobado']) }}">
                Aprobados ({{ $conteos['aprobados'] }})
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link {{ $estadoActual === 'Rechazado' ? 'active bg-success' : 'bg-white border text-dark' }}" href="{{ route('admin.pagos.index', ['estado' => 'Rechazado']) }}">
                Rechazados ({{ $conteos['rechazados'] }})
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link {{ $estadoActual === 'Todos' ? 'active bg-success' : 'bg-white border text-dark' }}" href="{{ route('admin.pagos.index', ['estado' => 'Todos']) }}">
                Todos
            </a>
        </li>
    </ul>

    <div class="card border-0 shadow-sm">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Fecha</th>
                        <th>Socio / Cédula</th>
                        <th>Medidor / Período</th>
                        <th>Método / Banco</th>
                        <th>Referencia</th>
                        <th class="text-end">Valor</th>
                        <th class="text-center">Estado</th>
                        <th class="text-end">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($pagos as $pago)
                        @php
                            $planilla = $pago->planilla;
                            $medidor = $planilla->medidor;
                            $socio = $medidor->user;
                            $esPdf = $pago->comprobante_path && str_ends_with(strtolower($pago->comprobante_path), '.pdf');
                        @endphp
                        <tr>
                            <td class="small">{{ $pago->fecha_pago?->format('d/m/Y H:i') }}</td>
                            <td>
                                <div class="fw-semibold small">{{ $socio->name }}</div>
                                <div class="text-muted" style="font-size: 0.78rem;">C.I. {{ $socio->cedula }}</div>
                            </td>
                            <td>
                                <span class="badge bg-light text-dark border">{{ $medidor->codigo_medidor }}</span>
                                <div class="small text-muted">{{ $planilla->periodo }}</div>
                            </td>
                            <td class="small">
                                <div>{{ $pago->metodo_pago }}</div>
                                <div class="text-muted">{{ $pago->banco_origen ?? 'Ventanilla' }}</div>
                            </td>
                            <td class="small font-monospace">{{ $pago->numero_referencia ?? '—' }}</td>
                            <td class="text-end fw-bold">${{ number_format((float) $planilla->valor_total, 2) }}</td>
                            <td class="text-center">
                                @if ($pago->estado_validacion === 'En verificación')
                                    <span class="badge bg-info text-dark">En verificación</span>
                                @elseif ($pago->estado_validacion === 'Aprobado')
                                    <span class="badge bg-success">Aprobado</span>
                                @else
                                    <span class="badge bg-danger">Rechazado</span>
                                @endif
                            </td>
                            <td class="text-end">
                                <div class="d-inline-flex flex-wrap gap-1 justify-content-end">
                                    @if ($pago->comprobante_path)
                                        <button
                                            type="button"
                                            class="btn btn-outline-primary btn-sm"
                                            data-bs-toggle="modal"
                                            data-bs-target="#modalComprobante-{{ $pago->id }}"
                                        >
                                            <i class="bi bi-eye me-1"></i>Ver Comprobante
                                        </button>
                                    @endif

                                    @if ($pago->estado_validacion === 'En verificación')
                                        <form method="POST" action="{{ route('admin.pagos.aprobar', $pago) }}" class="m-0" onsubmit="return confirm('¿Confirmas aprobar este pago y emitir el recibo PDF?');">
                                            @csrf
                                            <button type="submit" class="btn btn-success btn-sm">
                                                <i class="bi bi-check-lg me-1"></i>Aprobar Pago
                                            </button>
                                        </form>

                                        <button
                                            type="button"
                                            class="btn btn-outline-danger btn-sm"
                                            data-bs-toggle="modal"
                                            data-bs-target="#modalRechazar-{{ $pago->id }}"
                                        >
                                            <i class="bi bi-x-lg me-1"></i>Rechazar Pago
                                        </button>
                                    @elseif ($pago->estado_validacion === 'Aprobado' && $pago->recibo)
                                        <a href="{{ route('recibos.descargar', $pago->recibo) }}" class="btn btn-outline-success btn-sm">
                                            <i class="bi bi-file-earmark-pdf me-1"></i>{{ $pago->recibo->numero_recibo }}
                                        </a>
                                    @endif
                                </div>
                            </td>
                        </tr>
                        @if ($pago->estado_validacion === 'Rechazado' && $pago->observacion_admin)
                            <tr class="table-danger">
                                <td colspan="8" class="small py-2">
                                    <strong>Motivo del rechazo:</strong> {{ $pago->observacion_admin }}
                                    @if ($pago->validador)
                                        <span class="text-muted">({{ $pago->validador->name }})</span>
                                    @endif
                                </td>
                            </tr>
                        @endif
                    @empty
                        <tr>
                            <td colspan="8" class="text-center py-4 text-muted">
                                No hay registros de pagos para el filtro seleccionado.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($pagos->hasPages())
            <div class="card-footer bg-white">
                {{ $pagos->links() }}
            </div>
        @endif
    </div>

    {{-- Modales para ver comprobante y rechazar --}}
    @foreach ($pagos as $pago)
        @if ($pago->comprobante_path)
            @php
                $esPdf = str_ends_with(strtolower($pago->comprobante_path), '.pdf');
            @endphp
            <div class="modal fade" id="modalComprobante-{{ $pago->id }}" tabindex="-1" aria-hidden="true">
                <div class="modal-dialog modal-lg modal-dialog-centered">
                    <div class="modal-content">
                        <div class="modal-header">
                            <div>
                                <h5 class="modal-title fw-bold">Comprobante — Ref. {{ $pago->numero_referencia ?? 'S/N' }}</h5>
                                <small class="text-muted">
                                    {{ $pago->planilla->medidor->user->name }} &middot; {{ $pago->banco_origen }} &middot; ${{ number_format((float) $pago->planilla->valor_total, 2) }}
                                </small>
                            </div>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                        </div>
                        <div class="modal-body text-center bg-light">
                            @if ($esPdf)
                                <iframe src="{{ route('admin.pagos.comprobante', $pago) }}" style="width:100%; height:500px; border:none;"></iframe>
                            @else
                                <img src="{{ route('admin.pagos.comprobante', $pago) }}" alt="Comprobante de pago" class="img-fluid rounded shadow-sm" style="max-height: 520px;">
                            @endif
                        </div>
                        <div class="modal-footer">
                            <a href="{{ route('admin.pagos.comprobante', $pago) }}" target="_blank" class="btn btn-outline-secondary btn-sm">
                                <i class="bi bi-box-arrow-up-right me-1"></i>Abrir en nueva pestaña
                            </a>
                            <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cerrar</button>
                        </div>
                    </div>
                </div>
            </div>
        @endif

        @if ($pago->estado_validacion === 'En verificación')
            @php
                $esRechazoActivo = (int) session('open_reject_modal_pago_id') === (int) $pago->id;
            @endphp
            <div class="modal fade" id="modalRechazar-{{ $pago->id }}" tabindex="-1" aria-hidden="true">
                <div class="modal-dialog modal-dialog-centered">
                    <div class="modal-content">
                        <div class="modal-header">
                            <h5 class="modal-title fw-bold text-danger">Rechazar Comprobante</h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                        </div>
                        <form method="POST" action="{{ route('admin.pagos.rechazar', $pago) }}">
                            @csrf
                            <div class="modal-body">
                                <p class="small text-muted">
                                    Socio: <strong>{{ $pago->planilla->medidor->user->name }}</strong> ({{ $pago->planilla->periodo }})<br>
                                    Referencia: <code>{{ $pago->numero_referencia }}</code>
                                </p>
                                @if ($esRechazoActivo && $errors->any())
                                    <div class="alert alert-danger small">
                                        @foreach ($errors->all() as $error)
                                            <div>{{ $error }}</div>
                                        @endforeach
                                    </div>
                                @endif
                                <div class="mb-3">
                                    <label for="observacion_admin_{{ $pago->id }}" class="form-label fw-semibold">Motivo del rechazo *</label>
                                    <textarea
                                        id="observacion_admin_{{ $pago->id }}"
                                        name="observacion_admin"
                                        rows="3"
                                        class="form-control"
                                        placeholder="Ej. Comprobante borroso o el monto no coincide con la planilla."
                                        required
                                    >{{ $esRechazoActivo ? old('observacion_admin') : '' }}</textarea>
                                    <div class="form-text">Este mensaje será visible para el socio en la consulta pública.</div>
                                </div>
                            </div>
                            <div class="modal-footer">
                                <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Cancelar</button>
                                <button type="submit" class="btn btn-danger btn-sm">Confirmar rechazo</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        @endif
    @endforeach
@endsection

@if (session('open_reject_modal_pago_id'))
    @push('scripts')
        <script>
            document.addEventListener('DOMContentLoaded', function () {
                const modalEl = document.getElementById('modalRechazar-{{ session('open_reject_modal_pago_id') }}');
                if (modalEl && typeof bootstrap !== 'undefined') {
                    new bootstrap.Modal(modalEl).show();
                }
            });
        </script>
    @endpush
@endif
