<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Symfony\Component\HttpFoundation\Response;

class RequireCompatibilityDatabase
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! Schema::hasTable('SOCIOS')) {
            return redirect()->route('demo.workflow')->with(
                'status',
                'Este módulo requiere el adaptador de compatibilidad. La demo pública usa exclusivamente el modelo nuevo y datos sintéticos.',
            );
        }

        return $next($request);
    }
}
