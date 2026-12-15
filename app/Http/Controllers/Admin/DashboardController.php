<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Medidor;
use App\Models\Pago;
use App\Models\Planilla;
use App\Models\User;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        $inicioMes = now()->startOfMonth();
        $finMes = now()->endOfMonth();

        $totalRecaudadoMes = (float) Planilla::whereHas('pagos', function ($query) use ($inicioMes, $finMes): void {
            $query->where('estado_validacion', 'Aprobado')
                ->whereBetween('fecha_pago', [$inicioMes, $finMes]);
        })->sum('valor_total');

        $totalPendienteCobro = (float) Planilla::whereIn('estado', ['Pendiente', 'Rechazado'])
            ->sum('valor_total');

        $comprobantesEnVerificacion = Pago::where('estado_validacion', 'En verificación')->count();

        $totalSocios = User::where('role', 'socio')->count();
        $medidoresActivos = Medidor::where('estado', 'activo')->count();

        $ultimosPagosPendientes = Pago::with('planilla.medidor.user')
            ->where('estado_validacion', 'En verificación')
            ->orderBy('created_at')
            ->limit(5)
            ->get();

        $ultimosRecibos = Pago::with(['planilla.medidor.user', 'recibo'])
            ->where('estado_validacion', 'Aprobado')
            ->orderByDesc('fecha_pago')
            ->limit(5)
            ->get();

        return view('admin.dashboard', [
            'totalRecaudadoMes' => $totalRecaudadoMes,
            'totalPendienteCobro' => $totalPendienteCobro,
            'comprobantesEnVerificacion' => $comprobantesEnVerificacion,
            'totalSocios' => $totalSocios,
            'medidoresActivos' => $medidoresActivos,
            'ultimosPagosPendientes' => $ultimosPagosPendientes,
            'ultimosRecibos' => $ultimosRecibos,
        ]);
    }
}
