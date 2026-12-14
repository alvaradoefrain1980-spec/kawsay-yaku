<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class LoginController extends Controller
{
    public function showLoginForm(): View
    {
        return view('auth.login');
    }

    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'login' => ['required', 'string'],
            'password' => ['required', 'string'],
        ], [
            'login.required' => 'Ingresa tu correo electrónico o número de cédula.',
            'password.required' => 'Ingresa tu contraseña.',
        ]);

        $loginValue = trim($credentials['login']);
        $field = filter_var($loginValue, FILTER_VALIDATE_EMAIL) ? 'email' : 'cedula';

        $attempt = Auth::attempt([
            $field => $loginValue,
            'password' => $credentials['password'],
        ], $request->boolean('remember'));

        if (! $attempt) {
            return back()
                ->withErrors(['login' => 'Las credenciales ingresadas no son válidas.'])
                ->withInput($request->only('login', 'remember'));
        }

        $request->session()->regenerate();

        $user = $request->user();
        $defaultRoute = $user && $user->isAdmin()
            ? route('admin.dashboard')
            : route('socio.dashboard');

        return redirect()->intended($defaultRoute);
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
