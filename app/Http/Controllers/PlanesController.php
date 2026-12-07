<?php

namespace App\Http\Controllers;

use App\Legacy\PlanesReadRepository;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class PlanesController extends Controller
{
    public function index(Request $request, PlanesReadRepository $planesReadRepository): View
    {
        $search = trim((string) $request->query('q', ''));
        $validatedSearch = mb_substr($search, 0, 100);

        return view('planes.index', [
            'planes' => $planesReadRepository->paginatePlanes($validatedSearch, 20),
            'search' => $validatedSearch,
        ]);
    }

    public function show(int $plan, PlanesReadRepository $planesReadRepository): View
    {
        $planData = $planesReadRepository->findPlanById($plan);

        abort_if($planData === null, 404);

        return view('planes.show', [
            'plan' => $planData,
            'modelos' => $planesReadRepository->getModelosByPlanId($plan),
            'summary' => $planesReadRepository->getPlanSummaryById($plan),
            'socios' => $planesReadRepository->getSociosByPlanId($plan, 20),
        ]);
    }
}
