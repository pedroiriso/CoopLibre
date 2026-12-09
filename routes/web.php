<?php

use App\Http\Controllers\CuotasController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DemoWorkflowController;
use App\Http\Controllers\InscripcionesController;
use App\Http\Controllers\ModulePreviewController;
use App\Http\Controllers\PaymentFormulaController;
use App\Http\Controllers\PaymentSimulationController;
use App\Http\Controllers\PlanesController;
use App\Http\Controllers\SociosController;
use Illuminate\Support\Facades\Route;

Route::get('/', DashboardController::class)->name('dashboard');
Route::get('/demo/recorrido', DemoWorkflowController::class)->name('demo.workflow');

Route::middleware('compatibility.database')->group(function (): void {
    Route::get('/socios', [SociosController::class, 'index'])->name('socios.index');
    Route::get('/socios/nuevo', [SociosController::class, 'create'])->name('socios.create');
    Route::post('/socios', [SociosController::class, 'store'])->name('socios.store');
    Route::get('/socios/{socio}/editar', [SociosController::class, 'edit'])->name('socios.edit');
    Route::put('/socios/{socio}', [SociosController::class, 'update'])->name('socios.update');
    Route::get('/socios/{socio}', [SociosController::class, 'show'])->name('socios.show');

    Route::get('/planes', [PlanesController::class, 'index'])->name('planes.index');
    Route::get('/planes/{plan}', [PlanesController::class, 'show'])->name('planes.show');

    Route::get('/inscripciones', [InscripcionesController::class, 'index'])->name('inscripciones.index');
    Route::get('/inscripciones/{inscripcion}', [InscripcionesController::class, 'show'])->name('inscripciones.show');

    Route::get('/cuotas', [CuotasController::class, 'index'])->name('cuotas.index');
    Route::get('/cuotas/{cuota}', [CuotasController::class, 'show'])->name('cuotas.show');

    Route::get('/ingresos/pagos-socios', PaymentSimulationController::class)->name('pagos-socios.index');
    Route::post('/ingresos/pagos-socios', [PaymentSimulationController::class, 'confirm'])->name('pagos-socios.confirm');
    Route::get('/ingresos/formula-imputacion', PaymentFormulaController::class)->name('payment-formula.show');
});
Route::get('/modulos/{module}', ModulePreviewController::class)
    ->whereIn('module', ['egresos', 'informes', 'utilidades', 'contabilidad', 'transferencias', 'facturacion'])
    ->name('modules.show');
