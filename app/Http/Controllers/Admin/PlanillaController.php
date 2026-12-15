<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Medidor;
use App\Models\Planilla;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PlanillaController extends Controller
{
    public function index(Request $request): View
    {
        $periodo = trim((string) $request->query('periodo', ''));
        $estado = trim((string) $request->query('estado', ''));
        $busqueda = trim((string) $request->query('q', ''));

        $planillas = Planilla::with(['medidor.user', 'pagoAprobado.recibo'])
            ->when($periodo !== '', fn ($q) => $q->where('periodo', $periodo))
            ->when($estado !== '', fn ($q) => $q->where('estado', $estado))
            ->when($busqueda !== '', function ($q) use ($busqueda): void {
                $like = "%{$busqueda}%";
                $q->whereHas('medidor', function ($m) use ($like): void {
                    $m->where('codigo_medidor', 'like', $like)
                        ->orWhereHas('user', fn ($u) => $u->where('name', 'like', $like)->orWhere('cedula', 'like', $like));
                });
            })
            ->orderByDesc('periodo')
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        return view('admin.planillas.index', [
            'planillas' => $planillas,
            'periodo' => $periodo,
            'estado' => $estado,
            'busqueda' => $busqueda,
        ]);
    }

    public function create(Request $request): View
    {
        $medidores = Medidor::with([
            'user',
            'planillas' => fn ($q) => $q->orderByDesc('periodo')->orderByDesc('id'),
        ])
            ->where('estado', 'activo')
            ->orderBy('codigo_medidor')
            ->get()
            ->map(function (Medidor $medidor): array {
                $ultima = $medidor->planillas->first();

                return [
                    'id' => $medidor->id,
                    'codigo_medidor' => $medidor->codigo_medidor,
                    'socio_nombre' => $medidor->user?->name ?? 'Sin socio',
                    'socio_cedula' => $medidor->user?->cedula ?? '',
                    'ultima_lectura' => $ultima?->lectura_actual ?? 0,
                    'ultimo_periodo' => $ultima?->periodo,
                ];
            });

        return view('admin.planillas.create', [
            'medidores' => $medidores,
            'medidorSeleccionadoId' => $request->query('medidor_id'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $datos = $request->validate([
            'medidor_id' => ['required', 'exists:medidores,id'],
            'periodo' => [
                'required',
                'regex:/^\d{4}-\d{2}$/',
                Rule::unique('planillas', 'periodo')->where(
                    fn ($query) => $query->where('medidor_id', $request->input('medidor_id'))
                ),
            ],
            'lectura_anterior' => ['required', 'integer', 'min:0'],
            'lectura_actual' => ['required', 'integer', 'gte:lectura_anterior'],
            'fecha_emision' => ['required', 'date'],
            'fecha_vencimiento' => ['required', 'date', 'after_or_equal:fecha_emision'],
            'tarifa_base' => ['nullable', 'numeric', 'min:0'],
            'metros_base' => ['nullable', 'integer', 'min:0'],
            'valor_m3_adicional' => ['nullable', 'numeric', 'min:0'],
        ], [
            'periodo.regex' => 'El período debe tener el formato AAAA-MM (ej. 2026-12).',
            'periodo.unique' => 'Ya existe una planilla emitida para este medidor en el período indicado.',
            'lectura_actual.gte' => 'La lectura actual no puede ser menor que la lectura anterior.',
            'fecha_vencimiento.after_or_equal' => 'La fecha de vencimiento debe ser igual o posterior a la fecha de emisión.',
        ]);

        $lecturaAnterior = (int) $datos['lectura_anterior'];
        $lecturaActual = (int) $datos['lectura_actual'];
        $consumoM3 = $lecturaActual - $lecturaAnterior;

        $tarifaBase = isset($datos['tarifa_base']) ? (float) $datos['tarifa_base'] : 3.00;
        $metrosBase = isset($datos['metros_base']) ? (int) $datos['metros_base'] : 15;
        $valorAdicional = isset($datos['valor_m3_adicional']) ? (float) $datos['valor_m3_adicional'] : 0.35;

        $valorTotal = Planilla::calcularValor($consumoM3, $tarifaBase, $metrosBase, $valorAdicional);

        $planilla = Planilla::create([
            'medidor_id' => $datos['medidor_id'],
            'periodo' => $datos['periodo'],
            'lectura_anterior' => $lecturaAnterior,
            'lectura_actual' => $lecturaActual,
            'consumo_m3' => $consumoM3,
            'valor_total' => $valorTotal,
            'fecha_emision' => $datos['fecha_emision'],
            'fecha_vencimiento' => $datos['fecha_vencimiento'],
            'estado' => 'Pendiente',
        ]);

        return redirect()
            ->route('admin.planillas.index')
            ->with(
                'success',
                "Planilla emitida para {$planilla->medidor->codigo_medidor} ({$planilla->periodo}): {$consumoM3} m³ — Total $" . number_format($valorTotal, 2)
            );
    }
}
