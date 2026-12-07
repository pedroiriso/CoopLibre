<?php

namespace App\Http\Controllers;

use Illuminate\Contracts\View\View;

class ModulePreviewController extends Controller
{
    public function __invoke(string $module): View
    {
        $modules = [
            'egresos' => [
                'title' => 'Egresos',
                'description' => 'Caja, proveedores, órdenes de pago y movimientos de salida.',
                'areas' => ['Caja diaria', 'Proveedores', 'Órdenes de pago', 'Gastos bancarios'],
            ],
            'informes' => [
                'title' => 'Informes',
                'description' => 'Consultas operativas y reportes de socios, cuotas, caja y planes.',
                'areas' => ['Estado de socios', 'Deuda por plan', 'Movimientos de caja', 'Resumen de cobranzas'],
            ],
            'utilidades' => [
                'title' => 'Utilidades',
                'description' => 'Administración de usuarios, permisos, parámetros y registros de actividad.',
                'areas' => ['Usuarios y grupos', 'Permisos por acción', 'Parámetros generales', 'Logs de actividad'],
            ],
            'contabilidad' => [
                'title' => 'Contabilidad',
                'description' => 'Circuitos contables y libros asociados a la gestión de la cooperativa.',
                'areas' => ['Plan de cuentas', 'Asientos', 'Libro diario', 'Sumas y saldos'],
            ],
            'transferencias' => [
                'title' => 'Transferencias',
                'description' => 'Procesamiento bancario, depósitos y conciliación de movimientos.',
                'areas' => ['Depósitos', 'Transferencias', 'Conciliación', 'Pagos Link'],
            ],
            'facturacion' => [
                'title' => 'Facturación',
                'description' => 'Comprobantes, recibos e integración con servicios fiscales.',
                'areas' => ['Comprobantes', 'Recibos', 'Clientes', 'Integración fiscal'],
            ],
        ];

        abort_unless(array_key_exists($module, $modules), 404);

        return view('modules.show', [
            'module' => $module,
            'moduleData' => $modules[$module],
        ]);
    }
}
