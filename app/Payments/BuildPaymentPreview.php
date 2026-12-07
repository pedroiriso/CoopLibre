<?php

namespace App\Payments;

use App\Legacy\PaymentFormulaReadRepository;
use Illuminate\Support\Collection;

class BuildPaymentPreview
{
    public function __construct(private readonly PaymentFormulaReadRepository $formulaRepository) {}

    /**
     * @param  Collection<int, object>  $cuotas
     * @param  array<int, int>  $selectedCuotaIds
     * @return array{allocations: array<int, array<string, mixed>>, installment_amount: float, interdeposit_amount: float, total_amount: float, allocated_amount: float, unallocated_amount: float}
     */
    public function handle(Collection $cuotas, array $selectedCuotaIds, float $installmentAmount, float $interdepositAmount): array
    {
        $selectedIds = collect($selectedCuotaIds)->unique();
        $remainingAmount = $installmentAmount;
        $allocatedAmount = 0.0;

        $allocations = $cuotas
            ->filter(static fn (object $cuota): bool => $selectedIds->contains((int) $cuota->id_cuota))
            ->sortBy([
                [static fn (object $cuota): string => (string) ($cuota->fec_vto_iso ?? '9999-12-31'), 'asc'],
                [static fn (object $cuota): int => (int) $cuota->id_cuota, 'asc'],
            ])
            ->map(function (object $cuota) use (&$remainingAmount, &$allocatedAmount): array {
                $formula = $this->formulaRepository->byId(isset($cuota->id_formula) ? (int) $cuota->id_formula : null);
                $baseRules = $formula['rules']
                    ->filter(static fn (object $rule): bool => (int) $rule->value_type_id === 1)
                    ->sortBy('allocation_order')
                    ->values();
                $knownBalance = $cuota->saldo_cuota === null ? null : max(0, (float) $cuota->saldo_cuota);
                $amount = $knownBalance === null ? 0.0 : min($knownBalance, $remainingAmount);
                $remainingAmount = max(0, $remainingAmount - $amount);
                $allocatedAmount += $amount;

                $baseValue = max(0, (float) ($cuota->importe_cuota ?? 0));
                $alreadyPaid = max(0, (float) ($cuota->pagado_cuota ?? 0));
                $fundAllocations = [];
                $toAllocate = $amount;

                foreach ($baseRules as $rule) {
                    $target = round($baseValue * ((float) $rule->percentage / 100), 2);
                    $paidHere = min($target, $alreadyPaid);
                    $alreadyPaid = max(0, $alreadyPaid - $paidHere);
                    $applied = min(max(0, $target - $paidHere), $toAllocate);
                    $toAllocate = max(0, $toAllocate - $applied);

                    $fundAllocations[] = [
                        'fund_id' => (int) $rule->fund_id,
                        'fund' => (string) $rule->fund,
                        'percentage' => (float) $rule->percentage,
                        'target' => $target,
                        'amount' => round($applied, 2),
                    ];
                }

                return [
                    'id_cuota' => (int) $cuota->id_cuota,
                    'num_vto' => $cuota->num_vto,
                    'fec_vto' => $cuota->fec_vto,
                    'known_balance' => $knownBalance,
                    'amount' => round($amount, 2),
                    'fund_allocations' => $fundAllocations,
                    'formula_id' => $formula['id'],
                    'formula_name' => $formula['name'],
                ];
            })
            ->values()
            ->all();

        return [
            'allocations' => $allocations,
            'installment_amount' => round($installmentAmount, 2),
            'interdeposit_amount' => round($interdepositAmount, 2),
            'total_amount' => round($installmentAmount + $interdepositAmount, 2),
            'allocated_amount' => round($allocatedAmount, 2),
            'unallocated_amount' => round(max(0, $remainingAmount), 2),
            'interdeposit_fund' => 'Administrativo',
        ];
    }
}
