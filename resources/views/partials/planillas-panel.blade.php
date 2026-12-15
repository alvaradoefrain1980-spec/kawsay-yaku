@php
    $socio = $resultado['socio'];
    $medidores = $resultado['medidores'];
    $planillas = $resultado['planillas'];
    $resumen = $resultado['resumen'];
    $junta = $resultado['junta'];

    $badgeClasses = [
        'Pendiente' => 'bg-warning text-dark',
        'En verificación' => 'bg-info text-dark',
        'Cancelado' => 'bg-success',
        'Rechazado' => 'bg-danger',
    ];
@endphp

<div class="card border-0 shadow-sm mb-4">
    <div class="card-body p-3 p-md-4">
        <div class="row g-3 align-items-center">
            <div class="col-lg-6">
                <div class="d-flex align-items-start gap-3">
                    <div class="rounded-circle bg-success-subtle text-success p-3 d-none d-sm-flex">
                        <i class="bi bi-person-badge fs-4"></i>
                    </div>
                    <div>
                        <span class="text-uppercase text-muted fw-semibold" style="font-size: 0.72rem;">Datos del Socio</span>
                        <h2 class="h5 mb-1 fw-bold">{{ $socio->name }}</h2>
                        <div class="text-muted small">
                            <div><i class="bi bi-geo-alt me-1"></i><strong>Sector:</strong> {{ $socio->direccion_sector }}</div>
                            <div><i class="bi bi-card-text me-1"></i><strong>Cédula:</strong> {{ $socio->cedula }}</div>
                            <div class="mt-1 d-flex flex-wrap gap-1 align-items-center">
                                <i class="bi bi-speedometer me-1"></i><strong>Medidor(es):</strong>
                                @foreach ($medidores as $medidor)
                                    <span class="badge bg-light text-dark border">
                                        {{ $medidor->codigo_medidor }}
                                        <span class="{{ $medidor->estado === 'activo' ? 'text-success' : 'text-danger' }}">
                                            ({{ ucfirst($medidor->estado) }})
                                        </span>
                                    </span>
                                @endforeach
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-lg-6">
                <div class="row g-2">
                    <div class="col-12 col-sm-4">
                        <div class="p-3 rounded-3 border bg-light h-100">
                            <div class="small text-muted">Total Adeudado</div>
                            <div class="fs-4 fw-bold {{ $resumen['total_adeudado'] > 0 ? 'text-danger' : 'text-success' }}">
                                ${{ number_format($resumen['total_adeudado'], 2) }}
                            </div>
                            <div class="text-muted" style="font-size: 0.75rem;">
                                {{ $resumen['cantidad_adeudadas'] }} planilla(s) por pagar
                            </div>
                        </div>
                    </div>
                    <div class="col-6 col-sm-4">
                        <div class="p-3 rounded-3 border bg-light h-100">
                            <div class="small text-muted">En verificación</div>
                            <div class="fs-4 fw-bold text-info-emphasis">{{ $resumen['cantidad_verificacion'] }}</div>
                            <div class="text-muted" style="font-size: 0.75rem;">En revisión</div>
                        </div>
                    </div>
                    <div class="col-6 col-sm-4">
                        <div class="p-3 rounded-3 border bg-light h-100">
                            <div class="small text-muted">Canceladas</div>
                            <div class="fs-4 fw-bold text-success">{{ $resumen['cantidad_canceladas'] }}</div>
                            <div class="text-muted" style="font-size: 0.75rem;">Con historial</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

@if ($planillas->isEmpty())
    <div class="alert alert-info shadow-sm">
        <i class="bi bi-info-circle me-2"></i>No existen planillas registradas para este medidor hasta el momento.
    </div>
@else
    {{-- Vista móvil (tarjetas) --}}
    <div class="d-md-none d-flex flex-column gap-3 mb-4">
        @foreach ($planillas as $planilla)
            @php
                $badge = $badgeClasses[$planilla->estado] ?? 'bg-secondary';
                $ultimoRechazo = $planilla->estado === 'Rechazado'
                    ? $planilla->pagos->firstWhere('estado_validacion', 'Rechazado')
                    : null;
                $recibo = $planilla->pagoAprobado?->recibo;
            @endphp
            <div class="card border-0 shadow-sm">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-start mb-2">
                        <div>
                            <span class="fw-bold fs-6">Período {{ $planilla->periodo }}</span>
                            <div class="small text-muted">Medidor: {{ $planilla->medidor->codigo_medidor }}</div>
                        </div>
                        <span class="badge {{ $badge }}">{{ $planilla->estado }}</span>
                    </div>

                    <div class="row g-2 small text-muted mb-3">
                        <div class="col-6">
                            Lecturas: <strong>{{ $planilla->lectura_anterior }} → {{ $planilla->lectura_actual }}</strong>
                        </div>
                        <div class="col-6 text-end">
                            Consumo: <strong>{{ $planilla->consumo_m3 }} m³</strong>
                        </div>
                        <div class="col-6">
                            Vence: <strong>{{ $planilla->fecha_vencimiento->format('d/m/Y') }}</strong>
                        </div>
                        <div class="col-6 text-end">
                            Total: <strong class="text-dark fs-6">${{ number_format((float) $planilla->valor_total, 2) }}</strong>
                        </div>
                    </div>

                    @if ($ultimoRechazo && $ultimoRechazo->observacion_admin)
                        <div class="alert alert-danger py-2 px-3 small mb-3">
                            <strong><i class="bi bi-exclamation-circle me-1"></i>Observación del administrador:</strong>
                            {{ $ultimoRechazo->observacion_admin }}
                        </div>
                    @endif

                    <div class="d-grid gap-2">
                        @if (in_array($planilla->estado, ['Pendiente', 'Rechazado'], true))
                            <button
                                type="button"
                                class="btn btn-ky btn-sm"
                                data-bs-toggle="modal"
                                data-bs-target="#modalPago-{{ $planilla->id }}"
                            >
                                <i class="bi bi-upload me-1"></i>Reportar pago por transferencia / depósito
                            </button>
                        @elseif ($planilla->estado === 'En verificación')
                            <div class="text-center small text-info-emphasis bg-info-subtle rounded py-2">
                                <i class="bi bi-hourglass-split me-1"></i>Comprobante enviado, pendiente de aprobación
                            </div>
                        @elseif ($planilla->estado === 'Cancelado' && $recibo)
                            <a href="{{ URL::signedRoute('recibos.descargar', ['recibo' => $recibo]) }}" class="btn btn-outline-success btn-sm">
                                <i class="bi bi-file-earmark-pdf me-1"></i>Descargar Recibo ({{ $recibo->numero_recibo }})
                            </a>
                        @endif
                    </div>
                </div>
            </div>
        @endforeach
    </div>

    {{-- Vista escritorio (tabla responsiva) --}}
    <div class="card border-0 shadow-sm d-none d-md-block mb-4">
        <div class="card-header bg-white py-3">
            <h3 class="h6 mb-0 fw-bold"><i class="bi bi-receipt me-2 text-success"></i>Detalle de Planillas de Consumo</h3>
        </div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Período</th>
                        <th>Medidor</th>
                        <th>Lectura Ant. / Act.</th>
                        <th>Consumo</th>
                        <th>Vencimiento</th>
                        <th class="text-end">Valor Total</th>
                        <th class="text-center">Estado</th>
                        <th class="text-end">Acción</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($planillas as $planilla)
                        @php
                            $badge = $badgeClasses[$planilla->estado] ?? 'bg-secondary';
                            $ultimoRechazo = $planilla->estado === 'Rechazado'
                                ? $planilla->pagos->firstWhere('estado_validacion', 'Rechazado')
                                : null;
                            $recibo = $planilla->pagoAprobado?->recibo;
                        @endphp
                        <tr>
                            <td class="fw-semibold">{{ $planilla->periodo }}</td>
                            <td><span class="badge bg-light text-dark border">{{ $planilla->medidor->codigo_medidor }}</span></td>
                            <td>{{ $planilla->lectura_anterior }} / {{ $planilla->lectura_actual }}</td>
                            <td>{{ $planilla->consumo_m3 }} m³</td>
                            <td>{{ $planilla->fecha_vencimiento->format('d/m/Y') }}</td>
                            <td class="text-end fw-bold">${{ number_format((float) $planilla->valor_total, 2) }}</td>
                            <td class="text-center">
                                <span class="badge {{ $badge }}">{{ $planilla->estado }}</span>
                            </td>
                            <td class="text-end">
                                @if (in_array($planilla->estado, ['Pendiente', 'Rechazado'], true))
                                    <button
                                        type="button"
                                        class="btn btn-ky btn-sm"
                                        data-bs-toggle="modal"
                                        data-bs-target="#modalPago-{{ $planilla->id }}"
                                    >
                                        <i class="bi bi-upload me-1"></i>Reportar pago por transferencia / depósito
                                    </button>
                                @elseif ($planilla->estado === 'En verificación')
                                    <span class="small text-muted"><i class="bi bi-hourglass-split me-1"></i>En revisión</span>
                                @elseif ($planilla->estado === 'Cancelado' && $recibo)
                                    <a href="{{ URL::signedRoute('recibos.descargar', ['recibo' => $recibo]) }}" class="btn btn-outline-success btn-sm">
                                        <i class="bi bi-file-earmark-pdf me-1"></i>Descargar Recibo PDF
                                    </a>
                                @else
                                    <span class="small text-muted">Sin recibo</span>
                                @endif
                            </td>
                        </tr>
                        @if ($ultimoRechazo && $ultimoRechazo->observacion_admin)
                            <tr class="table-danger">
                                <td colspan="8" class="small py-2">
                                    <strong><i class="bi bi-exclamation-circle-fill me-1"></i>Observación del administrador ({{ $planilla->periodo }}):</strong>
                                    {{ $ultimoRechazo->observacion_admin }}
                                </td>
                            </tr>
                        @endif
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
@endif

{{-- Modales para reportar pago por transferencia o depósito --}}
@foreach ($planillas as $planilla)
    @if (in_array($planilla->estado, ['Pendiente', 'Rechazado'], true))
        @php
            $esModalActivo = (int) session('open_modal_planilla_id') === (int) $planilla->id;
        @endphp
        <div class="modal fade" id="modalPago-{{ $planilla->id }}" tabindex="-1" aria-labelledby="modalPagoLabel-{{ $planilla->id }}" aria-hidden="true">
            <div class="modal-dialog modal-lg modal-dialog-centered">
                <div class="modal-content border-0 shadow">
                    <div class="modal-header bg-white border-bottom">
                        <div>
                            <h5 class="modal-title fw-bold" id="modalPagoLabel-{{ $planilla->id }}">
                                Reportar pago — Período {{ $planilla->periodo }}
                            </h5>
                            <small class="text-muted">
                                Medidor {{ $planilla->medidor->codigo_medidor }} &middot; Total a pagar:
                                <strong class="text-dark">${{ number_format((float) $planilla->valor_total, 2) }}</strong>
                            </small>
                        </div>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                    </div>

                    <form method="POST" action="{{ route('planillas.reportar-pago', $planilla) }}" enctype="multipart/form-data">
                        @csrf
                        <input type="hidden" name="origen" value="{{ $origen }}">
                        <input type="hidden" name="q" value="{{ $busqueda ?? '' }}">

                        <div class="modal-body">
                            @if ($junta)
                                <div class="ky-bank-box rounded-3 p-3 mb-3">
                                    <div class="fw-bold text-teal mb-2">
                                        <i class="bi bi-bank me-1"></i>Datos Bancarios Oficiales — {{ $junta->nombre_junta }}
                                    </div>
                                    <div class="row g-2 small">
                                        <div class="col-sm-6"><strong>Banco:</strong> {{ $junta->banco_nombre }}</div>
                                        <div class="col-sm-6"><strong>Tipo de cuenta:</strong> {{ $junta->tipo_cuenta }}</div>
                                        <div class="col-sm-6"><strong>N.° de cuenta:</strong> <span class="user-select-all fw-bold">{{ $junta->numero_cuenta }}</span></div>
                                        <div class="col-sm-6"><strong>RUC:</strong> {{ $junta->ruc }}</div>
                                        <div class="col-12"><strong>Titular:</strong> {{ $junta->titular_cuenta }}</div>
                                    </div>
                                </div>
                            @endif

                            @if ($esModalActivo && $errors->any())
                                <div class="alert alert-danger small">
                                    <ul class="mb-0 ps-3">
                                        @foreach ($errors->all() as $error)
                                            <li>{{ $error }}</li>
                                        @endforeach
                                    </ul>
                                </div>
                            @endif

                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label for="metodo_pago_{{ $planilla->id }}" class="form-label fw-semibold">Método de pago *</label>
                                    <select id="metodo_pago_{{ $planilla->id }}" name="metodo_pago" class="form-select" required>
                                        <option value="">Selecciona una opción...</option>
                                        <option value="Transferencia" {{ ($esModalActivo ? old('metodo_pago') : '') === 'Transferencia' ? 'selected' : '' }}>Transferencia bancaria</option>
                                        <option value="Deposito" {{ ($esModalActivo ? old('metodo_pago') : '') === 'Deposito' ? 'selected' : '' }}>Depósito en ventanilla / corresponsal</option>
                                    </select>
                                </div>

                                <div class="col-md-6">
                                    <label for="banco_origen_{{ $planilla->id }}" class="form-label fw-semibold">Banco de origen *</label>
                                    <input
                                        id="banco_origen_{{ $planilla->id }}"
                                        type="text"
                                        name="banco_origen"
                                        class="form-control"
                                        list="bancosEcuador"
                                        value="{{ $esModalActivo ? old('banco_origen') : '' }}"
                                        placeholder="Ej. Banco Pichincha, BanEcuador, Deuna..."
                                        required
                                    >
                                </div>

                                <div class="col-md-6">
                                    <label for="numero_referencia_{{ $planilla->id }}" class="form-label fw-semibold">Número de referencia / comprobante *</label>
                                    <input
                                        id="numero_referencia_{{ $planilla->id }}"
                                        type="text"
                                        name="numero_referencia"
                                        class="form-control"
                                        value="{{ $esModalActivo ? old('numero_referencia') : '' }}"
                                        placeholder="Ej. 483920194"
                                        required
                                    >
                                    <div class="form-text">Debe ser único por cada comprobante bancario.</div>
                                </div>

                                <div class="col-md-6">
                                    <label for="email_{{ $planilla->id }}" class="form-label fw-semibold">Correo electrónico del socio *</label>
                                    <input
                                        id="email_{{ $planilla->id }}"
                                        type="email"
                                        name="email"
                                        class="form-control"
                                        value="{{ $esModalActivo ? old('email', $socio->email) : $socio->email }}"
                                        placeholder="correo@ejemplo.com"
                                        required
                                    >
                                    <div class="form-text">
                                        @if (empty($socio->email))
                                            Ingresa tu correo para enviarte el recibo PDF cuando se apruebe tu pago.
                                        @else
                                            Confirmamos tu correo para enviarte el recibo PDF al aprobar el pago.
                                        @endif
                                    </div>
                                </div>

                                <div class="col-12">
                                    <label for="comprobante_{{ $planilla->id }}" class="form-label fw-semibold">Comprobante (JPG, PNG o PDF — máx. 3 MB) *</label>
                                    <input
                                        id="comprobante_{{ $planilla->id }}"
                                        type="file"
                                        name="comprobante"
                                        class="form-control"
                                        accept=".jpg,.jpeg,.png,.pdf"
                                        required
                                    >
                                </div>
                            </div>
                        </div>

                        <div class="modal-footer bg-light">
                            <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancelar</button>
                            <button type="submit" class="btn btn-ky">
                                <i class="bi bi-send-check me-1"></i>Enviar comprobante para verificación
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    @endif
@endforeach

<datalist id="bancosEcuador">
    <option value="Banco Pichincha">
    <option value="BanEcuador">
    <option value="Banco Guayaquil">
    <option value="Banco del Pacífico">
    <option value="Produbanco">
    <option value="Cooperativa Jardín Azuayo">
    <option value="Cooperativa Policía Nacional">
    <option value="Deuna!">
</datalist>

@if (session('open_modal_planilla_id'))
    @push('scripts')
        <script>
            document.addEventListener('DOMContentLoaded', function () {
                const modalEl = document.getElementById('modalPago-{{ session('open_modal_planilla_id') }}');
                if (modalEl && typeof bootstrap !== 'undefined') {
                    new bootstrap.Modal(modalEl).show();
                }
            });
        </script>
    @endpush
@endif
