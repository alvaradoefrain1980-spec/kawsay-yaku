<?php

namespace App\Services;

use App\Mail\ReciboPagoMail;
use App\Models\ConfiguracionJunta;
use App\Models\Pago;
use App\Models\Planilla;
use App\Models\Recibo;
use App\Models\User;
use Barryvdh\DomPDF\Facade\Pdf;
use DomainException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Throwable;

class ReciboService
{
    /**
     * Aprueba un pago en verificación, actualiza la planilla, genera el recibo PDF y envía el correo.
     */
    public function aprobarPago(Pago $pago, User $admin): Recibo
    {
        $recibo = DB::transaction(function () use ($pago, $admin): Recibo {
            $pagoBloqueado = Pago::with('planilla.medidor.user', 'recibo')
                ->lockForUpdate()
                ->findOrFail($pago->id);

            if ($pagoBloqueado->estado_validacion !== 'En verificación') {
                throw new DomainException('Este pago ya fue procesado anteriormente.');
            }

            $planilla = Planilla::lockForUpdate()->findOrFail($pagoBloqueado->planilla_id);

            if ($planilla->estado === 'Cancelado') {
                throw new DomainException('La planilla asociada ya se encuentra cancelada.');
            }

            $pagoBloqueado->update([
                'estado_validacion' => 'Aprobado',
                'validado_por' => $admin->id,
                'observacion_admin' => null,
            ]);

            $planilla->update([
                'estado' => 'Cancelado',
            ]);

            return $this->crearReciboConPdf($pagoBloqueado);
        });

        $this->intentarEnviarCorreo($recibo);

        return $recibo->fresh();
    }

    /**
     * Registra un cobro presencial en efectivo, aprueba al instante, emite recibo PDF y envía correo si aplica.
     */
    public function registrarCobroEfectivo(Planilla $planilla, User $admin, ?string $observacion = null): Recibo
    {
        $recibo = DB::transaction(function () use ($planilla, $admin, $observacion): Recibo {
            $planillaBloqueada = Planilla::with('medidor.user')
                ->lockForUpdate()
                ->findOrFail($planilla->id);

            if (! in_array($planillaBloqueada->estado, ['Pendiente', 'Rechazado'], true)) {
                throw new DomainException('Solo se pueden cobrar en ventanilla planillas en estado Pendiente o Rechazado.');
            }

            $tienePagoActivo = $planillaBloqueada->pagos()
                ->whereIn('estado_validacion', ['En verificación', 'Aprobado'])
                ->exists();

            if ($tienePagoActivo) {
                throw new DomainException('Esta planilla ya tiene un pago aprobado o en verificación.');
            }

            $pago = Pago::create([
                'planilla_id' => $planillaBloqueada->id,
                'metodo_pago' => 'Efectivo',
                'numero_referencia' => null,
                'banco_origen' => null,
                'comprobante_path' => null,
                'estado_validacion' => 'Aprobado',
                'observacion_admin' => $observacion ? trim($observacion) : 'Cobro presencial en ventanilla de la junta.',
                'validado_por' => $admin->id,
                'fecha_pago' => now(),
            ]);

            $planillaBloqueada->update([
                'estado' => 'Cancelado',
            ]);

            return $this->crearReciboConPdf($pago);
        });

        $this->intentarEnviarCorreo($recibo);

        return $recibo->fresh();
    }

    /**
     * Genera el PDF del recibo en el disco público si aún no existe.
     */
    public function asegurarPdfEnDisco(Recibo $recibo): string
    {
        if (! Storage::disk('public')->exists($recibo->pdf_path)) {
            $recibo->loadMissing([
                'pago.planilla.medidor.user',
                'pago.validador',
            ]);

            $junta = ConfiguracionJunta::first();

            $pdf = Pdf::loadView('pdf.recibo', [
                'recibo' => $recibo,
                'pago' => $recibo->pago,
                'planilla' => $recibo->pago->planilla,
                'medidor' => $recibo->pago->planilla->medidor,
                'socio' => $recibo->pago->planilla->medidor->user,
                'junta' => $junta,
            ])->setPaper('a4', 'portrait');

            Storage::disk('public')->put($recibo->pdf_path, $pdf->output());
        }

        return $recibo->pdf_path;
    }

    private function crearReciboConPdf(Pago $pago): Recibo
    {
        $numeroRecibo = $this->generarSiguienteNumeroRecibo();
        $pdfPath = "recibos/{$numeroRecibo}.pdf";

        $recibo = Recibo::create([
            'pago_id' => $pago->id,
            'numero_recibo' => $numeroRecibo,
            'pdf_path' => $pdfPath,
            'enviado_correo' => false,
        ]);

        $this->asegurarPdfEnDisco($recibo);

        return $recibo;
    }

    private function generarSiguienteNumeroRecibo(): string
    {
        $anio = now()->format('Y');
        $prefijo = "REC-{$anio}-";

        $ultimo = Recibo::where('numero_recibo', 'like', "{$prefijo}%")
            ->lockForUpdate()
            ->orderByDesc('numero_recibo')
            ->value('numero_recibo');

        $siguiente = $ultimo
            ? ((int) substr($ultimo, strlen($prefijo))) + 1
            : 1;

        return sprintf('%s%04d', $prefijo, $siguiente);
    }

    private function intentarEnviarCorreo(Recibo $recibo): void
    {
        $recibo->loadMissing('pago.planilla.medidor.user');
        $socio = $recibo->pago?->planilla?->medidor?->user;

        if (! $socio || empty($socio->email)) {
            return;
        }

        try {
            $junta = ConfiguracionJunta::first();
            Mail::to($socio->email)->send(new ReciboPagoMail($recibo, $junta));
            $recibo->update(['enviado_correo' => true]);
        } catch (Throwable $e) {
            Log::warning('No se pudo enviar el recibo por correo SMTP.', [
                'recibo_id' => $recibo->id,
                'email' => $socio->email,
                'error' => $e->getMessage(),
            ]);
        }
    }
}
