<?php

use App\Http\Controllers\Admin\ConfiguracionJuntaController;
use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\PagoValidacionController;
use App\Http\Controllers\Admin\PlanillaController;
use App\Http\Controllers\Admin\SocioMedidorController;
use App\Http\Controllers\Admin\VentanillaController;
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
            Route::get('/dashboard', [AdminDashboardController::class, 'index'])->name('dashboard');

            // Bandeja de validación de comprobantes
            Route::get('/pagos', [PagoValidacionController::class, 'index'])->name('pagos.index');
            Route::get('/pagos/{pago}/comprobante', [PagoValidacionController::class, 'verComprobante'])->name('pagos.comprobante');
            Route::post('/pagos/{pago}/aprobar', [PagoValidacionController::class, 'aprobar'])->name('pagos.aprobar');
            Route::post('/pagos/{pago}/rechazar', [PagoValidacionController::class, 'rechazar'])->name('pagos.rechazar');

            // Cobro presencial en ventanilla (Efectivo)
            Route::get('/ventanilla', [VentanillaController::class, 'index'])->name('ventanilla.index');
            Route::post('/ventanilla/planillas/{planilla}/cobrar', [VentanillaController::class, 'cobrar'])->name('ventanilla.cobrar');

            // CRUD Socios y Medidores
            Route::get('/socios', [SocioMedidorController::class, 'index'])->name('socios.index');
            Route::get('/socios/crear', [SocioMedidorController::class, 'create'])->name('socios.create');
            Route::post('/socios', [SocioMedidorController::class, 'store'])->name('socios.store');
            Route::get('/socios/{socio}/editar', [SocioMedidorController::class, 'edit'])->name('socios.edit');
            Route::put('/socios/{socio}', [SocioMedidorController::class, 'update'])->name('socios.update');
            Route::delete('/socios/{socio}', [SocioMedidorController::class, 'destroy'])->name('socios.destroy');
            Route::post('/socios/{socio}/medidores', [SocioMedidorController::class, 'storeMedidor'])->name('socios.medidores.store');
            Route::put('/medidores/{medidor}', [SocioMedidorController::class, 'updateMedidor'])->name('medidores.update');

            // Planillas y Lecturas
            Route::get('/planillas', [PlanillaController::class, 'index'])->name('planillas.index');
            Route::get('/planillas/crear', [PlanillaController::class, 'create'])->name('planillas.create');
            Route::post('/planillas', [PlanillaController::class, 'store'])->name('planillas.store');

            // Configuración de la Junta
            Route::get('/configuracion', [ConfiguracionJuntaController::class, 'edit'])->name('configuracion.edit');
            Route::put('/configuracion', [ConfiguracionJuntaController::class, 'update'])->name('configuracion.update');
        });

    Route::prefix('socio')
        ->name('socio.')
        ->middleware('socio')
        ->group(function () {
            Route::get('/dashboard', [SocioDashboardController::class, 'index'])->name('dashboard');
        });
});
