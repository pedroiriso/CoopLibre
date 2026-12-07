<?php

namespace App\Http\Controllers;

use App\Http\Requests\ConfirmPaymentSimulationRequest;
use App\Legacy\InscripcionesReadRepository;
use App\Payments\BuildPaymentPreview;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;

class PaymentSimulationController extends Controller
{
    public function __invoke(
        Request $request,
        InscripcionesReadRepository $inscripcionesReadRepository,
        BuildPaymentPreview $buildPaymentPreview,
    ): View {
        $search = mb_substr(trim((string) $request->query('q', '')), 0, 100);
        $selectedInscripcionId = $request->integer('inscripcion');
        $selectedInscripcionId = $selectedInscripcionId > 0 ? $selectedInscripcionId : null;
        $selectedInscripcion = $selectedInscripcionId === null
            ? null
            : $inscripcionesReadRepository->findInscripcionById($selectedInscripcionId);

        abort_if($selectedInscripcionId !== null && $selectedInscripcion === null, 404);

        $cuotas = $selectedInscripcion === null
            ? collect()
            : $inscripcionesReadRepository->getOperationalCuotasByInscripcionId(
                $selectedInscripcionId,
                (string) ($selectedInscripcion->cerrada ?? '0') === '1',
            );
        $simulatedAmount = $this->simulatedAmount($request);
        $interdepositAmount = $this->interdepositAmount($request);
        $simulatedDate = $this->simulatedDate($request);
        $paymentMethod = $this->paymentMethod($request);
        $selectedCuotaIds = $this->selectedCuotaIds($request);
        [$periodFrom, $periodTo] = $this->installmentPeriod($request);
        $filteredCuotas = $cuotas
            ->filter(static fn (object $cuota): bool => $cuota->fec_vto_iso !== null
                && $cuota->fec_vto_iso >= $periodFrom
                && $cuota->fec_vto_iso <= $periodTo)
            ->sortByDesc(static fn (object $cuota): string => $cuota->fec_vto_iso)
            ->values();
        $installmentPage = max(1, $request->integer('cuotas_page', 1));
        $paginatedCuotas = new LengthAwarePaginator(
            $filteredCuotas->forPage($installmentPage, 12)->values(),
            $filteredCuotas->count(),
            12,
            $installmentPage,
            [
                'path' => $request->url(),
                'pageName' => 'cuotas_page',
                'query' => $request->query(),
            ],
        );
        $knownBalance = $cuotas->sum(static fn (object $cuota): float => (float) ($cuota->saldo_cuota ?? 0));
        $paymentPreview = $selectedInscripcion === null || $simulatedAmount <= 0 || $selectedCuotaIds === []
            ? null
            : $buildPaymentPreview->handle($cuotas, $selectedCuotaIds, $simulatedAmount, $interdepositAmount);
        $latestPaidCuota = $cuotas
            ->filter(static fn (object $cuota): bool => (float) ($cuota->pagado_cuota ?? 0) > 0)
            ->sortByDesc(static fn (object $cuota): string => (string) ($cuota->fec_vto_iso ?? ''))
            ->first();
        $nextPendingCuota = $cuotas
            ->filter(static fn (object $cuota): bool => (int) ($cuota->num_vto ?? 0) > 0
                && (float) ($cuota->pagado_cuota ?? 0) === 0.0
                && ($cuota->saldo_cuota === null || (float) $cuota->saldo_cuota > 0))
            ->sortBy(static fn (object $cuota): string => (string) ($cuota->fec_vto_iso ?? '9999-12-31'))
            ->first();

        return view('payments.index', [
            'search' => $search,
            'inscripciones' => $inscripcionesReadRepository->paginateInscripciones($search, null, 12),
            'selectedInscripcion' => $selectedInscripcion,
            'cuotas' => $cuotas,
            'paginatedCuotas' => $paginatedCuotas,
            'periodFrom' => $periodFrom,
            'periodTo' => $periodTo,
            'knownBalance' => $knownBalance,
            'knownInstallments' => $cuotas->filter(static fn (object $cuota): bool => $cuota->saldo_cuota !== null)->count(),
            'simulatedAmount' => $simulatedAmount,
            'interdepositAmount' => $interdepositAmount,
            'simulatedDate' => $simulatedDate,
            'paymentMethod' => $paymentMethod,
            'selectedCuotaIds' => $selectedCuotaIds,
            'paymentPreview' => $paymentPreview,
            'latestPaidCuota' => $latestPaidCuota,
            'nextPendingCuota' => $nextPendingCuota,
            'confirmedReceipt' => $request->session()->get('payment_simulation.receipt'),
        ]);
    }

    public function confirm(
        ConfirmPaymentSimulationRequest $request,
        InscripcionesReadRepository $inscripcionesReadRepository,
        BuildPaymentPreview $buildPaymentPreview,
    ): RedirectResponse {
        $validated = $request->validated();
        $inscripcionId = (int) $validated['inscripcion'];
        $inscripcion = $inscripcionesReadRepository->findInscripcionById($inscripcionId);

        abort_if($inscripcion === null, 404);

        $cuotas = $inscripcionesReadRepository->getOperationalCuotasByInscripcionId(
            $inscripcionId,
            (string) ($inscripcion->cerrada ?? '0') === '1',
        );
        $selectedCuotaIds = array_map('intval', $validated['cuotas']);
        $availableCuotaIds = $cuotas
            ->filter(static fn (object $cuota): bool => $cuota->saldo_cuota !== null && (float) $cuota->saldo_cuota > 0)
            ->pluck('id_cuota')
            ->map(static fn (mixed $id): int => (int) $id);

        if (collect($selectedCuotaIds)->contains(static fn (int $id): bool => ! $availableCuotaIds->contains($id))) {
            return back()->withErrors(['cuotas' => 'Una de las cuotas elegidas no tiene saldo pendiente conocido para esta inscripción.'])->withInput();
        }

        $preview = $buildPaymentPreview->handle(
            $cuotas,
            $selectedCuotaIds,
            (float) $validated['importe'],
            (float) $validated['interdeposito'],
        );

        $request->session()->put('payment_simulation.receipt', [
            'reference' => 'SIM-'.now()->format('Ymd-His'),
            'inscripcion_id' => $inscripcionId,
            'socio' => $inscripcion->nom_socio ?: 'Socio sin nombre',
            'date' => $validated['fecha_pago'],
            'payment_method' => $validated['medio_pago'],
            ...$preview,
        ]);

        return redirect()->route('pagos-socios.index', [
            'q' => $validated['q'] ?? null,
            'inscripcion' => $inscripcionId,
            'fecha_pago' => $validated['fecha_pago'],
            'medio_pago' => $validated['medio_pago'],
            'importe' => $validated['importe'],
            'interdeposito' => $validated['interdeposito'],
            'cuotas' => $selectedCuotaIds,
            'desde' => $validated['desde'] ?? null,
            'hasta' => $validated['hasta'] ?? null,
        ])->with('payment_simulation.confirmed', 'Pago de prueba confirmado. No se modificó ninguna base contable.');
    }

    private function simulatedAmount(Request $request): float
    {
        $amount = (string) $request->query('importe', '');

        if ($amount === '' || ! is_numeric($amount)) {
            return 0;
        }

        return min(999999999.99, max(0, (float) $amount));
    }

    private function interdepositAmount(Request $request): float
    {
        $amount = (string) $request->query('interdeposito', '4000');

        if (! is_numeric($amount)) {
            return 4000;
        }

        return min(999999999.99, max(0, (float) $amount));
    }

    private function simulatedDate(Request $request): string
    {
        $date = (string) $request->query('fecha_pago', '');

        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) === 1) {
            return $date;
        }

        return now()->toDateString();
    }

    private function paymentMethod(Request $request): string
    {
        $method = (string) $request->query('medio_pago', 'efectivo');

        return in_array($method, ['efectivo', 'transferencia', 'deposito'], true) ? $method : 'efectivo';
    }

    /** @return array<int, int> */
    private function selectedCuotaIds(Request $request): array
    {
        $ids = $request->query('cuotas', []);

        if (! is_array($ids)) {
            return [];
        }

        return collect($ids)
            ->filter(static fn (mixed $id): bool => filter_var($id, FILTER_VALIDATE_INT) !== false && (int) $id > 0)
            ->map(static fn (mixed $id): int => (int) $id)
            ->unique()
            ->values()
            ->all();
    }

    /** @return array{string, string} */
    private function installmentPeriod(Request $request): array
    {
        $today = CarbonImmutable::today();
        $cycleYear = $today->month >= 8 ? $today->year : $today->year - 1;
        $defaultFrom = CarbonImmutable::create($cycleYear, 8, 1)->toDateString();
        $defaultTo = CarbonImmutable::create($cycleYear + 1, 9, 30)->toDateString();

        return [
            $this->validDate((string) $request->query('desde', ''), $defaultFrom),
            $this->validDate((string) $request->query('hasta', ''), $defaultTo),
        ];
    }

    private function validDate(string $date, string $fallback): string
    {
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) !== 1) {
            return $fallback;
        }

        try {
            return CarbonImmutable::createFromFormat('!Y-m-d', $date)->toDateString();
        } catch (\Throwable) {
            return $fallback;
        }
    }
}
