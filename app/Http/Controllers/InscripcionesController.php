<?php

namespace App\Http\Controllers;

use App\Legacy\InscripcionesReadRepository;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class InscripcionesController extends Controller
{
    public function index(Request $request, InscripcionesReadRepository $inscripcionesReadRepository): View
    {
        $search = trim((string) $request->query('q', ''));
        $validatedSearch = mb_substr($search, 0, 100);
        $selectedPlan = $request->query('plan');
        $validatedPlan = $selectedPlan !== null && filter_var($selectedPlan, FILTER_VALIDATE_INT) !== false
            ? (int) $selectedPlan
            : null;

        return view('inscripciones.index', [
            'inscripciones' => $inscripcionesReadRepository->paginateInscripciones($validatedSearch, $validatedPlan, 20),
            'planes' => $inscripcionesReadRepository->listPlanOptions(),
            'search' => $validatedSearch,
            'selectedPlan' => $validatedPlan,
        ]);
    }

    public function show(Request $request, int $inscripcion, InscripcionesReadRepository $inscripcionesReadRepository): View
    {
        $inscripcionData = $inscripcionesReadRepository->findInscripcionById($inscripcion);

        abort_if($inscripcionData === null, 404);

        $paymentDateFrom = $this->validDate($request->query('pago_desde'));
        $paymentDateTo = $this->validDate($request->query('pago_hasta'));
        $paymentConcept = mb_substr(trim((string) $request->query('concepto', '')), 0, 40);
        $paymentConcept = $paymentConcept === '' ? null : $paymentConcept;
        $paymentConcepts = $inscripcionesReadRepository->listPaymentConceptsByInscripcionId($inscripcion);
        if ($paymentConcept !== null && ! $paymentConcepts->containsStrict($paymentConcept)) {
            $paymentConcept = null;
        }

        return view('inscripciones.show', [
            'inscripcion' => $inscripcionData,
            'summary' => $inscripcionesReadRepository->getCuotasSummaryByInscripcionId($inscripcion),
            'cuotas' => $inscripcionesReadRepository->getOperationalCuotasByInscripcionId(
                $inscripcion,
                (string) ($inscripcionData->cerrada ?? '0') === '1',
            ),
            'cerradaLabel' => $inscripcionesReadRepository->formatBinaryFlag($inscripcionData->cerrada),
            'cierreManualLabel' => $inscripcionesReadRepository->formatBinaryFlag($inscripcionData->cierre_manual),
            'pagaBonoLabel' => $inscripcionesReadRepository->formatBinaryFlag($inscripcionData->paga_bono),
            'casaEntregadaLabel' => $inscripcionesReadRepository->formatBinaryFlag($inscripcionData->casa_entregada),
            'paymentHistory' => $inscripcionesReadRepository->getPaymentHistoryByInscripcionId(
                $inscripcion,
                $paymentDateFrom,
                $paymentDateTo,
                $paymentConcept,
            ),
            'paymentConcepts' => $paymentConcepts,
            'paymentDateFrom' => $paymentDateFrom,
            'paymentDateTo' => $paymentDateTo,
            'paymentConcept' => $paymentConcept,
        ]);
    }

    private function validDate(mixed $value): ?string
    {
        $date = is_string($value) ? $value : '';

        return preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) === 1 ? $date : null;
    }
}
