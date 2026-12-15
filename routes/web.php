<?php

use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\PublicConsultaController;
use App\Http\Controllers\ReciboController;
use App\Http\Controllers\Socio\DashboardController as SocioDashboardController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
*/

Route::get('/', [PublicConsultaController::class, 'index'])->name('public.consulta');
Route::post('/planillas/{planilla}/reportar-pago', [PublicConsultaController::class, 'reportarPago'])
    ->name('planillas.reportar-pago');
Route::get('/recibos/{recibo}/descargar', [ReciboController::class, 'descargar'])
    ->name('recibos.descargar');

Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'showLoginForm'])->name('login');
    Route::post('/login', [LoginController::class, 'login'])->name('login.attempt');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [LoginController::class, 'logout'])->name('logout');

    Route::get('/home', function (Request $request) {
        return redirect()->route($request->user()->isAdmin() ? 'admin.dashboard' : 'socio.dashboard');
    })->name('home');

    Route::prefix('admin')
        ->name('admin.')
        ->middleware('admin')
        ->group(function () {
            Route::get('/dashboard', function () {
                return view('admin.dashboard');
            })->name('dashboard');
        });

    Route::prefix('socio')
        ->name('socio.')
        ->middleware('socio')
        ->group(function () {
            Route::get('/dashboard', [SocioDashboardController::class, 'index'])->name('dashboard');
        });
});
