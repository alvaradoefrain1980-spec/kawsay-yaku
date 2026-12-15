<?php

namespace App\Services;

use App\Models\ConfiguracionJunta;
use App\Models\Medidor;
use App\Models\Planilla;
use App\Models\User;
use Illuminate\Support\Collection;

class ConsultaPlanillasService
{
    /**
     * Busca un socio por código de medidor o número de cédula (sin requerir sesión).
     *
     * @return array{socio: User, medidores: Collection<int, Medidor>, planillas: Collection<int, Planilla>, resumen: array<string, float|int>, junta: ?ConfiguracionJunta}|null
     */
    public function buscarPorTermino(string $termino): ?array
    {
        $limpio = trim($termino);

        if ($limpio === '') {
            return null;
        }

        $medidor = Medidor::with('user')
            ->whereRaw('LOWER(codigo_medidor) = ?', [mb_strtolower($limpio)])
            ->first();

        if ($medidor && $medidor->user) {
            return $this->construirResultado($medidor->user, collect([$medidor]));
        }

        $socio = User::with('medidores')
            ->where('role', 'socio')
            ->where('cedula', $limpio)
            ->first();

        if (! $socio) {
            return null;
        }

        return $this->construirResultado($socio, $socio->medidores);
    }

    /**
     * Obtiene el resumen y las planillas completas de un socio autenticado.
     *
     * @return array{socio: User, medidores: Collection<int, Medidor>, planillas: Collection<int, Planilla>, resumen: array<string, float|int>, junta: ?ConfiguracionJunta}
     */
    public function obtenerParaSocio(User $socio): array
    {
        $socio->loadMissing('medidores');

        return $this->construirResultado($socio, $socio->medidores);
    }

    /**
     * Construye la estructura uniforme de planillas y totales para la vista.
     *
     * @param  Collection<int, Medidor>  $medidores
     * @return array{socio: User, medidores: Collection<int, Medidor>, planillas: Collection<int, Planilla>, resumen: array<string, float|int>, junta: ?ConfiguracionJunta}
     */
    private function construirResultado(User $socio, Collection $medidores): array
    {
        $medidorIds = $medidores->pluck('id');

        $planillas = Planilla::with([
            'medidor',
            'pagos' => fn ($query) => $query->orderByDesc('id'),
            'pagoAprobado.recibo',
        ])
            ->whereIn('medidor_id', $medidorIds)
            ->orderByDesc('periodo')
            ->orderByDesc('id')
            ->get();

        $planillasAdeudadas = $planillas->whereIn('estado', ['Pendiente', 'Rechazado']);

        return [
            'socio' => $socio,
            'medidores' => $medidores,
            'planillas' => $planillas,
            'resumen' => [
                'total_adeudado' => (float) $planillasAdeudadas->sum('valor_total'),
                'cantidad_adeudadas' => $planillasAdeudadas->count(),
                'cantidad_verificacion' => $planillas->where('estado', 'En verificación')->count(),
                'cantidad_canceladas' => $planillas->where('estado', 'Cancelado')->count(),
            ],
            'junta' => ConfiguracionJunta::first(),
        ];
    }
}
