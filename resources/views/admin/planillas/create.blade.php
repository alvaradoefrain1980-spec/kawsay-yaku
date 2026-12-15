@extends('layouts.admin')

@section('title', 'Emitir Planilla - JAAP Kawsay Yaku')

@section('admin_content')
    <div class="d-flex justify-content-between align-items-center mb-3">
        <div>
            <h1 class="h4 fw-bold mb-0">Emitir Planilla Mensual</h1>
            <small class="text-muted">Selecciona el medidor, registra la lectura actual y el sistema calculará el consumo y valor.</small>
        </div>
        <a href="{{ route('admin.planillas.index') }}" class="btn btn-outline-secondary btn-sm">Volver</a>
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

            <form method="POST" action="{{ route('admin.planillas.store') }}" id="formPlanilla">
                @csrf

                <div class="row g-3">
                    <div class="col-md-8">
                        <label for="medidor_id" class="form-label fw-semibold">Medidor activo *</label>
                        <select id="medidor_id" name="medidor_id" class="form-select" required>
                            <option value="">Selecciona un medidor...</option>
                            @foreach ($medidores as $medidor)
                                <option
                                    value="{{ $medidor['id'] }}"
                                    data-lectura="{{ $medidor['ultima_lectura'] }}"
                                    data-periodo="{{ $medidor['ultimo_periodo'] }}"
                                    {{ (string) old('medidor_id', $medidorSeleccionadoId) === (string) $medidor['id'] ? 'selected' : '' }}
                                >
                                    {{ $medidor['codigo_medidor'] }} — {{ $medidor['socio_nombre'] }} (Últ. lectura: {{ $medidor['ultima_lectura'] }} m³)
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-md-4">
                        <label for="periodo" class="form-label fw-semibold">Período (AAAA-MM) *</label>
                        <input id="periodo" type="text" name="periodo" class="form-control" value="{{ old('periodo', now()->format('Y-m')) }}" placeholder="2026-12" required>
                    </div>

                    <div class="col-md-4">
                        <label for="lectura_anterior" class="form-label fw-semibold">Lectura anterior (m³) *</label>
                        <input id="lectura_anterior" type="number" min="0" name="lectura_anterior" class="form-control" value="{{ old('lectura_anterior', 0) }}" required>
                    </div>

                    <div class="col-md-4">
                        <label for="lectura_actual" class="form-label fw-semibold">Lectura actual (m³) *</label>
                        <input id="lectura_actual" type="number" min="0" name="lectura_actual" class="form-control" value="{{ old('lectura_actual') }}" required>
                    </div>

                    <div class="col-md-4">
                        <label class="form-label fw-semibold">Consumo calculado</label>
                        <div class="form-control bg-light fw-bold" id="previewConsumo">0 m³</div>
                    </div>

                    <div class="col-md-4">
                        <label for="tarifa_base" class="form-label fw-semibold">Tarifa base ($)</label>
                        <input id="tarifa_base" type="number" step="0.01" min="0" name="tarifa_base" class="form-control" value="{{ old('tarifa_base', '3.00') }}">
                    </div>

                    <div class="col-md-4">
                        <label for="metros_base" class="form-label fw-semibold">Metros incluidos en base (m³)</label>
                        <input id="metros_base" type="number" min="0" name="metros_base" class="form-control" value="{{ old('metros_base', 15) }}">
                    </div>

                    <div class="col-md-4">
                        <label for="valor_m3_adicional" class="form-label fw-semibold">Valor m³ adicional ($)</label>
                        <input id="valor_m3_adicional" type="number" step="0.01" min="0" name="valor_m3_adicional" class="form-control" value="{{ old('valor_m3_adicional', '0.35') }}">
                    </div>

                    <div class="col-md-4">
                        <label for="fecha_emision" class="form-label fw-semibold">Fecha de emisión *</label>
                        <input id="fecha_emision" type="date" name="fecha_emision" class="form-control" value="{{ old('fecha_emision', now()->toDateString()) }}" required>
                    </div>

                    <div class="col-md-4">
                        <label for="fecha_vencimiento" class="form-label fw-semibold">Fecha de vencimiento *</label>
                        <input id="fecha_vencimiento" type="date" name="fecha_vencimiento" class="form-control" value="{{ old('fecha_vencimiento', now()->addDays(15)->toDateString()) }}" required>
                    </div>

                    <div class="col-md-4">
                        <label class="form-label fw-semibold">Valor total estimado</label>
                        <div class="form-control bg-success-subtle text-success fw-bold fs-5" id="previewTotal">$3.00</div>
                    </div>
                </div>

                <div class="mt-4 text-end">
                    <button type="submit" class="btn btn-ky">
                        <i class="bi bi-check2-circle me-1"></i>Emitir Planilla
                    </button>
                </div>
            </form>
        </div>
    </div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const medidorSelect = document.getElementById('medidor_id');
    const anteriorInput = document.getElementById('lectura_anterior');
    const actualInput = document.getElementById('lectura_actual');
    const baseInput = document.getElementById('tarifa_base');
    const metrosBaseInput = document.getElementById('metros_base');
    const adicionalInput = document.getElementById('valor_m3_adicional');
    const previewConsumo = document.getElementById('previewConsumo');
    const previewTotal = document.getElementById('previewTotal');

    function recalcular() {
        const ant = parseInt(anteriorInput.value || '0', 10);
        const act = parseInt(actualInput.value || '0', 10);
        const consumo = Math.max(0, act - ant);
        const base = parseFloat(baseInput.value || '3.00');
        const metrosBase = parseInt(metrosBaseInput.value || '15', 10);
        const adicional = parseFloat(adicionalInput.value || '0.35');

        const total = consumo <= metrosBase
            ? base
            : base + ((consumo - metrosBase) * adicional);

        previewConsumo.textContent = consumo + ' m³';
        previewTotal.textContent = '$' + total.toFixed(2);
    }

    medidorSelect.addEventListener('change', function () {
        const opt = medidorSelect.options[medidorSelect.selectedIndex];
        if (opt && opt.dataset.lectura !== undefined) {
            anteriorInput.value = opt.dataset.lectura;
            recalcular();
        }
    });

    [anteriorInput, actualInput, baseInput, metrosBaseInput, adicionalInput].forEach(el => {
        el.addEventListener('input', recalcular);
    });

    recalcular();
});
</script>
@endpush
