<?php

namespace App\Http\Controllers;

use App\Legacy\PaymentFormulaReadRepository;
use Illuminate\Contracts\View\View;

class PaymentFormulaController extends Controller
{
    public function __invoke(PaymentFormulaReadRepository $repository): View
    {
        return view('payments.formula', [
            'formula' => $repository->current(),
            'history' => $repository->history(),
        ]);
    }
}
