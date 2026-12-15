<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ConfiguracionJunta;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ConfiguracionJuntaController extends Controller
{
    public function edit(): View
    {
        $junta = ConfiguracionJunta::firstOrCreate([], [
            'nombre_junta' => 'Junta Administradora de Agua Potable "Kawsay Yaku"',
            'ruc' => '1591702456001',
            'direccion' => 'San Juan de Muyuna, Tena, Napo',
            'banco_nombre' => 'Banco Pichincha',
            'tipo_cuenta' => 'Cuenta Corriente',
            'numero_cuenta' => '2100194857',
            'titular_cuenta' => 'JAAP Kawsay Yaku San Juan de Muyuna',
            'correo_contacto' => 'contacto@kawsayyaku.ec',
        ]);

        return view('admin.configuracion.edit', [
            'junta' => $junta,
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $datos = $request->validate([
            'nombre_junta' => ['required', 'string', 'max:255'],
            'ruc' => ['required', 'digits:13'],
            'direccion' => ['required', 'string', 'max:255'],
            'banco_nombre' => ['required', 'string', 'max:150'],
            'tipo_cuenta' => ['required', 'string', 'max:100'],
            'numero_cuenta' => ['required', 'string', 'max:100'],
            'titular_cuenta' => ['required', 'string', 'max:255'],
            'correo_contacto' => ['required', 'email', 'max:255'],
        ], [
            'ruc.digits' => 'El RUC debe tener exactamente 13 dígitos.',
        ]);

        $junta = ConfiguracionJunta::firstOrFail();
        $junta->update($datos);

        return redirect()
            ->route('admin.configuracion.edit')
            ->with('success', 'Configuración institucional y bancaria de la Junta actualizada.');
    }
}
