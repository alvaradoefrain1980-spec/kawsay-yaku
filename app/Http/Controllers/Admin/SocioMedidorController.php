<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Medidor;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class SocioMedidorController extends Controller
{
    public function index(Request $request): View
    {
        $busqueda = trim((string) $request->query('q', ''));

        $socios = User::with('medidores')
            ->where('role', 'socio')
            ->when($busqueda !== '', function ($query) use ($busqueda): void {
                $like = "%{$busqueda}%";
                $query->where(function ($sub) use ($like): void {
                    $sub->where('name', 'like', $like)
                        ->orWhere('cedula', 'like', $like)
                        ->orWhere('direccion_sector', 'like', $like)
                        ->orWhereHas('medidores', fn ($m) => $m->where('codigo_medidor', 'like', $like));
                });
            })
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        return view('admin.socios.index', [
            'socios' => $socios,
            'busqueda' => $busqueda,
        ]);
    }

    public function create(): View
    {
        return view('admin.socios.create');
    }

    public function store(Request $request): RedirectResponse
    {
        $datos = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'cedula' => ['required', 'digits:10', 'unique:users,cedula'],
            'email' => ['nullable', 'email', 'max:255', 'unique:users,email'],
            'telefono' => ['required', 'string', 'max:20'],
            'direccion_sector' => ['required', 'string', 'max:255'],
            'password' => ['nullable', 'string', 'min:6'],
            'codigo_medidor' => ['nullable', 'string', 'max:20', 'unique:medidores,codigo_medidor'],
            'numero_serie' => ['required_with:codigo_medidor', 'nullable', 'string', 'max:50'],
            'estado_medidor' => ['nullable', Rule::in(['activo', 'suspendido'])],
        ], [
            'cedula.digits' => 'La cédula debe tener exactamente 10 dígitos.',
            'cedula.unique' => 'Ya existe un usuario registrado con esta cédula.',
            'codigo_medidor.unique' => 'Ese código de medidor ya está asignado.',
            'numero_serie.required_with' => 'Ingresa el número de serie del medidor.',
        ]);

        $socio = DB::transaction(function () use ($datos): User {
            $socio = User::create([
                'name' => trim($datos['name']),
                'cedula' => $datos['cedula'],
                'email' => ! empty($datos['email']) ? mb_strtolower(trim($datos['email'])) : null,
                'telefono' => trim($datos['telefono']),
                'direccion_sector' => trim($datos['direccion_sector']),
                'role' => 'socio',
                'password' => Hash::make(! empty($datos['password']) ? $datos['password'] : $datos['cedula']),
            ]);

            if (! empty($datos['codigo_medidor'])) {
                Medidor::create([
                    'user_id' => $socio->id,
                    'codigo_medidor' => strtoupper(trim($datos['codigo_medidor'])),
                    'numero_serie' => trim($datos['numero_serie']),
                    'estado' => $datos['estado_medidor'] ?? 'activo',
                ]);
            }

            return $socio;
        });

        return redirect()
            ->route('admin.socios.edit', $socio)
            ->with('success', "Socio {$socio->name} registrado correctamente.");
    }

    public function edit(User $socio): View
    {
        abort_unless($socio->isSocio(), 404);
        $socio->load('medidores');

        return view('admin.socios.edit', [
            'socio' => $socio,
        ]);
    }

    public function update(Request $request, User $socio): RedirectResponse
    {
        abort_unless($socio->isSocio(), 404);

        $datos = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'cedula' => ['required', 'digits:10', Rule::unique('users', 'cedula')->ignore($socio->id)],
            'email' => ['nullable', 'email', 'max:255', Rule::unique('users', 'email')->ignore($socio->id)],
            'telefono' => ['required', 'string', 'max:20'],
            'direccion_sector' => ['required', 'string', 'max:255'],
            'password' => ['nullable', 'string', 'min:6'],
        ]);

        $actualizacion = [
            'name' => trim($datos['name']),
            'cedula' => $datos['cedula'],
            'email' => ! empty($datos['email']) ? mb_strtolower(trim($datos['email'])) : null,
            'telefono' => trim($datos['telefono']),
            'direccion_sector' => trim($datos['direccion_sector']),
        ];

        if (! empty($datos['password'])) {
            $actualizacion['password'] = Hash::make($datos['password']);
        }

        $socio->update($actualizacion);

        return redirect()
            ->route('admin.socios.edit', $socio)
            ->with('success', 'Datos del socio actualizados correctamente.');
    }

    public function destroy(User $socio): RedirectResponse
    {
        abort_unless($socio->isSocio(), 404);

        $nombre = $socio->name;
        $socio->delete();

        return redirect()
            ->route('admin.socios.index')
            ->with('success', "Socio {$nombre} eliminado del padrón.");
    }

    public function storeMedidor(Request $request, User $socio): RedirectResponse
    {
        abort_unless($socio->isSocio(), 404);

        $datos = $request->validate([
            'codigo_medidor' => ['required', 'string', 'max:20', 'unique:medidores,codigo_medidor'],
            'numero_serie' => ['required', 'string', 'max:50'],
            'estado' => ['required', Rule::in(['activo', 'suspendido'])],
        ]);

        Medidor::create([
            'user_id' => $socio->id,
            'codigo_medidor' => strtoupper(trim($datos['codigo_medidor'])),
            'numero_serie' => trim($datos['numero_serie']),
            'estado' => $datos['estado'],
        ]);

        return redirect()
            ->route('admin.socios.edit', $socio)
            ->with('success', 'Medidor asignado correctamente.');
    }

    public function updateMedidor(Request $request, Medidor $medidor): RedirectResponse
    {
        $datos = $request->validate([
            'codigo_medidor' => ['required', 'string', 'max:20', Rule::unique('medidores', 'codigo_medidor')->ignore($medidor->id)],
            'numero_serie' => ['required', 'string', 'max:50'],
            'estado' => ['required', Rule::in(['activo', 'suspendido'])],
        ]);

        $medidor->update([
            'codigo_medidor' => strtoupper(trim($datos['codigo_medidor'])),
            'numero_serie' => trim($datos['numero_serie']),
            'estado' => $datos['estado'],
        ]);

        return redirect()
            ->route('admin.socios.edit', $medidor->user_id)
            ->with('success', "Medidor {$medidor->codigo_medidor} actualizado.");
    }
}
