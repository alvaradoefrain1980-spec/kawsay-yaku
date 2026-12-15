<?php

namespace App\Http\Controllers\Socio;

use App\Http\Controllers\Controller;
use App\Services\ConsultaPlanillasService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __construct(
        private readonly ConsultaPlanillasService $consultaService
    ) {
    }

    public function index(Request $request): View
    {
        $resultado = $this->consultaService->obtenerParaSocio($request->user());

        return view('socio.dashboard', [
            'resultado' => $resultado,
        ]);
    }
}
