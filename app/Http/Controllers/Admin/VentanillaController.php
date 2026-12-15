<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Planilla;
use App\Models\Recibo;
use App\Models\User;
use App\Services\ConsultaPlanillasService;
use App\Services\ReciboService;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class VentanillaController extends Controller
{
    public function __construct(
        private readonly ConsultaPlanillasService $consultaService,
        private readonly ReciboService $reciboService
    ) {
    }

    public function index(Request $request): View
    {
        $busqueda = trim((string) $request->query('q', ''));
        $resultado = $busqueda !== '' ? $this->consultaService->buscarPorTermino($busqueda) : null;

        $reciboEmitido = session('recibo_emitido_id')
            ? Recibo::with('pago.planilla.medidor.user')->find(session('recibo_emitido_id'))
            : null;

        $sociosConPendientes = User::with('medidores')
            ->where('role', 'socio')
            ->whereHas('planillas', function ($query): void {
                $query->whereIn('planillas.estado', ['Pendiente', 'Rechazado']);
            })
            ->orderBy('name')
            ->get();

        return view('admin.ventanilla.index', [
            'busqueda' => $busqueda,
            'resultado' => $resultado,
            'sinResultados' => $busqueda !== '' && $resultado === null,
            'reciboEmitido' => $reciboEmitido,
            'sociosConPendientes' => $sociosConPendientes,
        ]);
    }

    public function cobrar(Request $request, Planilla $planilla): RedirectResponse
    {
        $request->validate([
            'observacion_admin' => ['nullable', 'string', 'max:300'],
        ]);

        $q = trim((string) $request->input('q', ''));

        try {
            $recibo = $this->reciboService->registrarCobroEfectivo(
                $planilla,
                $request->user(),
                $request->input('observacion_admin')
            );
        } catch (DomainException $e) {
            return redirect()
                ->route('admin.ventanilla.index', $q !== '' ? ['q' => $q] : [])
                ->with('error', $e->getMessage());
        }

        return redirect()
            ->route('admin.ventanilla.index', $q !== '' ? ['q' => $q] : [])
            ->with('success', "Cobro en efectivo registrado. Recibo {$recibo->numero_recibo} generado correctamente.")
            ->with('recibo_emitido_id', $recibo->id);
    }
}
