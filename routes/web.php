<?php

use App\Http\Controllers\CuotasController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DemoActionController;
use App\Http\Controllers\DemoWorkflowController;
use App\Http\Controllers\InscripcionesController;
use App\Http\Controllers\ModulePreviewController;
use App\Http\Controllers\PaymentFormulaController;
use App\Http\Controllers\PaymentSimulationController;
use App\Http\Controllers\PlanesController;
use App\Http\Controllers\SessionController;
use App\Http\Controllers\SociosController;
use Illuminate\Support\Facades\Route;

Route::get('/', DashboardController::class)->name('dashboard');
Route::middleware('guest')->group(function (): void {
    Route::get('/ingresar', [SessionController::class, 'create'])->name('login');
    Route::post('/ingresar', [SessionController::class, 'store'])->middleware('throttle:5,1')->name('login.store');
});
Route::post('/salir', [SessionController::class, 'destroy'])->middleware('auth')->name('logout');

Route::middleware(['auth', 'permission:demo.view'])->group(function (): void {
    Route::get('/demo/recorrido', DemoWorkflowController::class)->name('demo.workflow');
    Route::post('/demo/acciones/asociado', DemoActionController::class)
        ->defaults('action', 'member')->middleware('permission:members.manage')->name('demo.actions.member');
    Route::post('/demo/acciones/pago', DemoActionController::class)
        ->defaults('action', 'payment')->middleware('permission:payments.manage')->name('demo.actions.payment');
    Route::post('/demo/acciones/usuarios', DemoActionController::class)
        ->defaults('action', 'users')->middleware('permission:users.manage')->name('demo.actions.users');
});

Route::middleware('compatibility.database')->group(function (): void {
    Route::get('/socios', [SociosController::class, 'index'])->name('socios.index');
    Route::get('/socios/nuevo', [SociosController::class, 'create'])->name('socios.create');
    Route::post('/socios', [SociosController::class, 'store'])->middleware(['auth', 'permission:members.manage'])->name('socios.store');
    Route::get('/socios/{socio}/editar', [SociosController::class, 'edit'])->name('socios.edit');
    Route::put('/socios/{socio}', [SociosController::class, 'update'])->middleware(['auth', 'permission:members.manage'])->name('socios.update');
    Route::get('/socios/{socio}', [SociosController::class, 'show'])->name('socios.show');

    Route::get('/planes', [PlanesController::class, 'index'])->name('planes.index');
    Route::get('/planes/{plan}', [PlanesController::class, 'show'])->name('planes.show');

    Route::get('/inscripciones', [InscripcionesController::class, 'index'])->name('inscripciones.index');
    Route::get('/inscripciones/{inscripcion}', [InscripcionesController::class, 'show'])->name('inscripciones.show');

    Route::get('/cuotas', [CuotasController::class, 'index'])->name('cuotas.index');
    Route::get('/cuotas/{cuota}', [CuotasController::class, 'show'])->name('cuotas.show');

    Route::get('/ingresos/pagos-socios', PaymentSimulationController::class)->name('pagos-socios.index');
    Route::post('/ingresos/pagos-socios', [PaymentSimulationController::class, 'confirm'])->middleware(['auth', 'permission:payments.manage'])->name('pagos-socios.confirm');
    Route::get('/ingresos/formula-imputacion', PaymentFormulaController::class)->middleware(['auth', 'permission:formulas.manage'])->name('payment-formula.show');
});
Route::get('/modulos/{module}', ModulePreviewController::class)
    ->whereIn('module', ['egresos', 'informes', 'utilidades', 'contabilidad', 'transferencias', 'facturacion'])
    ->name('modules.show');
