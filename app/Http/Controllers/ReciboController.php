<?php

namespace App\Http\Controllers;

use App\Models\Recibo;
use App\Services\ReciboService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\Response;

class ReciboController extends Controller
{
    public function __construct(
        private readonly ReciboService $reciboService
    ) {
    }

    public function descargar(Request $request, Recibo $recibo): Response
    {
        $recibo->loadMissing('pago.planilla.medidor');

        $socioId = $recibo->pago?->planilla?->medidor?->user_id;
        $usuario = $request->user();

        $autorizadoPorSesion = $usuario && ($usuario->isAdmin() || $usuario->id === $socioId);

        if (! $request->hasValidSignature() && ! $autorizadoPorSesion) {
            abort(403, 'No tienes permisos para descargar este recibo.');
        }

        $ruta = $this->reciboService->asegurarPdfEnDisco($recibo);

        return Storage::disk('public')->download($ruta, "{$recibo->numero_recibo}.pdf", [
            'Content-Type' => 'application/pdf',
        ]);
    }
}
