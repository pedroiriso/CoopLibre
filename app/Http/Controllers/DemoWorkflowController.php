<?php

namespace App\Http\Controllers;

use App\Auth\LegacyAccessResolver;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DemoWorkflowController extends Controller
{
    public function __invoke(Request $request, LegacyAccessResolver $accessResolver): View
    {
        $journeys = DB::table('enrollments as e')
            ->join('members as member', 'member.id', '=', 'e.member_id')
            ->leftJoin('plans as plan', 'plan.id', '=', 'e.plan_id')
            ->leftJoin('models as model', 'model.id', '=', 'e.model_id')
            ->select([
                'e.id as enrollment_id',
                'member.member_code',
                'member.full_name',
                'plan.name as plan_name',
                'model.name as model_name',
            ])
            ->orderBy('e.id')
            ->get()
            ->map(function (object $journey): object {
                $installmentIds = DB::table('installments')
                    ->where('enrollment_id', $journey->enrollment_id)
                    ->pluck('id');
                $paymentIds = DB::table('payments')
                    ->where('enrollment_id', $journey->enrollment_id)
                    ->pluck('id');

                $journey->installments_count = $installmentIds->count();
                $journey->installments_total = DB::table('installments')->whereIn('id', $installmentIds)->sum('reference_amount');
                $journey->allocated_total = DB::table('payment_allocations')->whereIn('installment_id', $installmentIds)->sum('allocated_amount');
                $journey->payments_count = $paymentIds->count();
                $journey->receipts_count = DB::table('receipts')->whereIn('payment_id', $paymentIds)->count();

                return $journey;
            });

        $payment = DB::table('payments as payment')
            ->join('enrollments as enrollment', 'enrollment.id', '=', 'payment.enrollment_id')
            ->join('members as member', 'member.id', '=', 'enrollment.member_id')
            ->leftJoin('receipts as receipt', 'receipt.payment_id', '=', 'payment.id')
            ->where('payment.id', 1)
            ->select('payment.*', 'member.full_name', 'receipt.point_of_sale', 'receipt.receipt_number')
            ->first();

        $allocations = DB::table('payment_allocations as allocation')
            ->join('installments as installment', 'installment.id', '=', 'allocation.installment_id')
            ->where('allocation.payment_id', 1)
            ->select('allocation.*', 'installment.reference_amount')
            ->orderBy('allocation.id')
            ->get();

        $audit = DB::table('audit_events')->orderBy('occurred_at')->get();
        $access = $request->user()->legacy_user_id === null
            ? [
                'groups' => [$request->user()->role->label()],
                'actions' => $request->user()->role->permissions(),
            ]
            : $accessResolver->snapshot((int) $request->user()->legacy_user_id);

        return view('demo.workflow', compact('journeys', 'payment', 'allocations', 'audit', 'access'));
    }
}
