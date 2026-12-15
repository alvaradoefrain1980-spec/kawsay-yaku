<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Pago;
use App\Services\ReciboService;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

class PagoValidacionController extends Controller
{
    public function __construct(
        private readonly ReciboService $reciboService
    ) {
    }

    public function index(Request $request): View
    {
        $estado = (string) $request->query('estado', 'En verificación');
        $estadosPermitidos = ['En verificación', 'Aprobado', 'Rechazado', 'Todos'];

        if (! in_array($estado, $estadosPermitidos, true)) {
            $estado = 'En verificación';
        }

        $query = Pago::with(['planilla.medidor.user', 'validador', 'recibo'])
            ->orderByDesc('id');

        if ($estado !== 'Todos') {
            $query->where('estado_validacion', $estado);
        }

        $pagos = $query->paginate(15)->withQueryString();

        $conteos = [
            'en_verificacion' => Pago::where('estado_validacion', 'En verificación')->count(),
            'aprobados' => Pago::where('estado_validacion', 'Aprobado')->count(),
            'rechazados' => Pago::where('estado_validacion', 'Rechazado')->count(),
        ];

        return view('admin.pagos.index', [
            'pagos' => $pagos,
            'estadoActual' => $estado,
            'conteos' => $conteos,
        ]);
    }

    public function verComprobante(Pago $pago): Response
    {
        if (empty($pago->comprobante_path) || ! Storage::disk('public')->exists($pago->comprobante_path)) {
            abort(404, 'Comprobante no encontrado.');
        }

        return Storage::disk('public')->response($pago->comprobante_path);
    }

    public function aprobar(Request $request, Pago $pago): RedirectResponse
    {
        try {
            $recibo = $this->reciboService->aprobarPago($pago, $request->user());
        } catch (DomainException $e) {
            return redirect()
                ->route('admin.pagos.index')
                ->with('error', $e->getMessage());
        }

        $detalleCorreo = $recibo->enviado_correo
            ? 'y se envió el PDF por correo al socio.'
            : '(no se envió por correo porque el socio no tiene email configurado o falló el servidor SMTP).';

        return redirect()
            ->route('admin.pagos.index')
            ->with('success', "Pago aprobado. Se emitió el recibo {$recibo->numero_recibo} {$detalleCorreo}");
    }

    public function rechazar(Request $request, Pago $pago): RedirectResponse
    {
        $validator = Validator::make($request->all(), [
            'observacion_admin' => ['required', 'string', 'min:5', 'max:500'],
        ], [
            'observacion_admin.required' => 'Debes ingresar un motivo obligatorio para rechazar el comprobante.',
            'observacion_admin.min' => 'La observación debe tener al menos 5 caracteres.',
        ]);

        if ($validator->fails()) {
            return redirect()
                ->route('admin.pagos.index')
                ->withErrors($validator)
                ->withInput()
                ->with('open_reject_modal_pago_id', $pago->id);
        }

        $observacion = trim($validator->validated()['observacion_admin']);

        try {
            DB::transaction(function () use ($pago, $request, $observacion): void {
                $pagoBloqueado = Pago::with('planilla')
                    ->lockForUpdate()
                    ->findOrFail($pago->id);

                if ($pagoBloqueado->estado_validacion !== 'En verificación') {
                    throw new DomainException('Solo se pueden rechazar pagos que estén en verificación.');
                }

                $pagoBloqueado->update([
                    'estado_validacion' => 'Rechazado',
                    'observacion_admin' => $observacion,
                    'validado_por' => $request->user()->id,
                ]);

                $pagoBloqueado->planilla->update([
                    'estado' => 'Rechazado',
                ]);
            });
        } catch (DomainException $e) {
            return redirect()
                ->route('admin.pagos.index')
                ->with('error', $e->getMessage());
        }

        return redirect()
            ->route('admin.pagos.index')
            ->with('success', 'El comprobante fue rechazado y la observación quedó visible para el socio.');
    }
}
