<?php

namespace App\Http\Controllers;

use App\Models\ConfiguracionJunta;
use App\Models\Recibo;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\Response;

class ReciboController extends Controller
{
    public function descargar(Request $request, Recibo $recibo): Response
    {
        $recibo->loadMissing([
            'pago.planilla.medidor.user',
            'pago.validador',
        ]);

        $socioId = $recibo->pago?->planilla?->medidor?->user_id;
        $usuario = $request->user();

        $autorizadoPorSesion = $usuario && ($usuario->isAdmin() || $usuario->id === $socioId);

        if (! $request->hasValidSignature() && ! $autorizadoPorSesion) {
            abort(403, 'No tienes permisos para descargar este recibo.');
        }

        $nombreArchivo = $recibo->numero_recibo . '.pdf';

        if (! Storage::disk('public')->exists($recibo->pdf_path)) {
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

        return Storage::disk('public')->download($recibo->pdf_path, $nombreArchivo, [
            'Content-Type' => 'application/pdf',
        ]);
    }
}
