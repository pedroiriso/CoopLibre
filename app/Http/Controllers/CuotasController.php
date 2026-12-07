<?php

namespace App\Http\Controllers;

use App\Legacy\CuotasReadRepository;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class CuotasController extends Controller
{
    public function index(Request $request, CuotasReadRepository $cuotasReadRepository): View
    {
        $search = trim((string) $request->query('q', ''));
        $validatedSearch = mb_substr($search, 0, 100);

        $selectedPlan = $request->query('plan');
        $validatedPlan = $selectedPlan !== null && filter_var($selectedPlan, FILTER_VALIDATE_INT) !== false
            ? (int) $selectedPlan
            : null;

        $selectedEstado = $request->query('estado');
        $validatedEstado = $selectedEstado !== null && filter_var($selectedEstado, FILTER_VALIDATE_INT) !== false
            ? (int) $selectedEstado
            : null;

        $dateField = in_array($request->query('fecha_tipo'), ['vencimiento', 'imputacion'], true)
            ? (string) $request->query('fecha_tipo')
            : 'vencimiento';
        $dateFrom = $this->normalizeDate($request->query('desde'));
        $dateTo = $this->normalizeDate($request->query('hasta'));
        if ($dateFrom !== null && $dateTo !== null && $dateFrom > $dateTo) {
            [$dateFrom, $dateTo] = [$dateTo, $dateFrom];
        }
        $perPage = in_array((int) $request->query('por_pagina', 50), [20, 50, 100, 200], true)
            ? (int) $request->query('por_pagina', 50)
            : 50;

        return view('cuotas.index', [
            'cuotas' => $cuotasReadRepository->paginateCuotas(
                $validatedSearch,
                $validatedPlan,
                $validatedEstado,
                $dateField,
                $dateFrom,
                $dateTo,
                $perPage,
            ),
            'planes' => $cuotasReadRepository->listPlanOptions(),
            'estados' => $cuotasReadRepository->listEstadoOptions(),
            'search' => $validatedSearch,
            'selectedPlan' => $validatedPlan,
            'selectedEstado' => $validatedEstado,
            'dateField' => $dateField,
            'dateFrom' => $dateFrom,
            'dateTo' => $dateTo,
            'perPage' => $perPage,
        ]);
    }

    public function show(int $cuota, CuotasReadRepository $cuotasReadRepository): View
    {
        $cuotaData = $cuotasReadRepository->findCuotaById($cuota);

        abort_if($cuotaData === null, 404);

        return view('cuotas.show', [
            'cuota' => $cuotaData,
        ]);
    }

    private function normalizeDate(mixed $value): ?string
    {
        if (! is_string($value) || $value === '') {
            return null;
        }

        try {
            $date = Carbon::createFromFormat('Y-m-d', $value);

            return $date !== false && $date->format('Y-m-d') === $value ? $value : null;
        } catch (\Throwable) {
            return null;
        }
    }
}
