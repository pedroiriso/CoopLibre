<?php

namespace App\Http\Controllers;

use App\Legacy\SociosReadRepository;
use Illuminate\Contracts\View\View;

class DashboardController extends Controller
{
    public function __invoke(SociosReadRepository $sociosReadRepository): View
    {
        return view('dashboard', [
            'metrics' => $sociosReadRepository->getDashboardMetrics(),
        ]);
    }
}
