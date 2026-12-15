<?php

namespace App\Http\Controllers;

use App\Models\Pago;
use App\Models\Planilla;
use App\Services\ConsultaPlanillasService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PublicConsultaController extends Controller
{
    public function __construct(
        private readonly ConsultaPlanillasService $consultaService
    ) {
    }

    public function index(Request $request): View
    {
        $busqueda = trim((string) ($request->query('q') ?? $request->query('busqueda', '')));
        $resultado = $busqueda !== '' ? $this->consultaService->buscarPorTermino($busqueda) : null;

        return view('public.consulta', [
            'busqueda' => $busqueda,
            'resultado' => $resultado,
            'sinResultados' => $busqueda !== '' && $resultado === null,
        ]);
    }

    public function reportarPago(Request $request, Planilla $planilla): RedirectResponse
    {
        $planilla->loadMissing('medidor.user', 'pagos');
        $socio = $planilla->medidor?->user;

        if (! $socio) {
            abort(404);
        }

        if ($request->input('origen') === 'socio') {
            if (! $request->user() || $request->user()->id !== $socio->id) {
                abort(403, 'No autorizado para reportar el pago de esta planilla.');
            }
        }

        $redirectTo = $this->resolverDestino($request);

        if (! in_array($planilla->estado, ['Pendiente', 'Rechazado'], true)) {
            return redirect($redirectTo)
                ->with('error', 'Esta planilla ya se encuentra en verificación o cancelada y no admite un nuevo reporte.');
        }

        $tienePagoActivo = $planilla->pagos()
            ->whereIn('estado_validacion', ['En verificación', 'Aprobado'])
            ->exists();

        if ($tienePagoActivo) {
            return redirect($redirectTo)
                ->with('error', 'Ya existe un comprobante registrado para esta planilla.');
        }

        $validator = Validator::make($request->all(), [
            'metodo_pago' => ['required', Rule::in(['Transferencia', 'Deposito'])],
            'banco_origen' => ['required', 'string', 'max:100'],
            'numero_referencia' => ['required', 'string', 'max:100', 'unique:pagos,numero_referencia'],
            'email' => [
                'required',
                'email',
                'max:255',
                Rule::unique('users', 'email')->ignore($socio->id),
            ],
            'comprobante' => ['required', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:3072'],
        ], [
            'metodo_pago.required' => 'Selecciona el método de pago.',
            'metodo_pago.in' => 'El método de pago debe ser Transferencia o Depósito.',
            'banco_origen.required' => 'Ingresa el banco o cooperativa de origen.',
            'numero_referencia.required' => 'Ingresa el número de referencia o comprobante bancario.',
            'numero_referencia.unique' => 'Este número de referencia ya fue registrado anteriormente. Verifica tu comprobante.',
            'email.required' => 'Ingresa un correo electrónico para enviarte tu recibo cuando se apruebe el pago.',
            'email.email' => 'Ingresa un correo electrónico válido.',
            'email.unique' => 'Ese correo electrónico ya pertenece a otro usuario registrado.',
            'comprobante.required' => 'Adjunta la imagen o PDF del comprobante bancario.',
            'comprobante.mimes' => 'El comprobante debe ser una imagen JPG, PNG o un archivo PDF.',
            'comprobante.max' => 'El archivo del comprobante no puede superar los 3 MB.',
        ]);

        if ($validator->fails()) {
            return redirect($redirectTo)
                ->withErrors($validator)
                ->withInput()
                ->with('open_modal_planilla_id', $planilla->id);
        }

        $datos = $validator->validated();

        DB::transaction(function () use ($request, $planilla, $socio, $datos): void {
            $comprobantePath = $request->file('comprobante')->store('comprobantes', 'public');

            $emailNormalizado = mb_strtolower(trim($datos['email']));
            if (empty($socio->email) || $socio->email !== $emailNormalizado) {
                $socio->email = $emailNormalizado;
                $socio->save();
            }

            Pago::create([
                'planilla_id' => $planilla->id,
                'metodo_pago' => $datos['metodo_pago'],
                'numero_referencia' => trim($datos['numero_referencia']),
                'banco_origen' => trim($datos['banco_origen']),
                'comprobante_path' => $comprobantePath,
                'estado_validacion' => 'En verificación',
                'fecha_pago' => now(),
            ]);

            $planilla->update([
                'estado' => 'En verificación',
            ]);
        });

        return redirect($redirectTo)->with(
            'success',
            "Comprobante recibido para el período {$planilla->periodo} (Medidor {$planilla->medidor->codigo_medidor}). Tu pago quedó en verificación y te notificaremos a {$socio->fresh()->email} cuando sea aprobado."
        );
    }

    private function resolverDestino(Request $request): string
    {
        if ($request->input('origen') === 'socio') {
            return route('socio.dashboard');
        }

        $q = trim((string) $request->input('q', ''));

        return $q !== ''
            ? route('public.consulta', ['q' => $q])
            : route('public.consulta');
    }
}
