<?php

namespace App\Http\Controllers;

use App\Legacy\SociosReadRepository;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class DashboardController extends Controller
{
    public function __invoke(SociosReadRepository $sociosReadRepository): View
    {
        $demoMode = Schema::hasTable('members') && ! Schema::hasTable('SOCIOS');

        return view('dashboard', [
            'demoMode' => $demoMode,
            'metrics' => $demoMode ? [
                'socios' => DB::table('members')->count(),
                'inscripciones' => DB::table('enrollments')->count(),
                'cuotas' => DB::table('installments')->count(),
            ] : $sociosReadRepository->getDashboardMetrics(),
        ]);
    }
}
