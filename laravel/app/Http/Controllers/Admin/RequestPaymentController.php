<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\PaymentRequest;
use App\Http\Requests\Admin\VoidPaymentRequest;
use App\Models\DesignRequest;
use App\Models\Payment;
use App\Services\Payments;
use Illuminate\Http\RedirectResponse;

/** Payments the team received or returned outside the website. */
class RequestPaymentController extends Controller
{
    public function store(PaymentRequest $request, DesignRequest $designRequest, Payments $payments): RedirectResponse
    {
        $payments->record($designRequest, $request->paymentData(), $request->user());

        return back()->with('status', 'Payment saved.');
    }

    public function destroy(VoidPaymentRequest $request, DesignRequest $designRequest, Payment $payment, Payments $payments): RedirectResponse
    {
        $payments->void($payment, $request->validated('reason'));

        return back()->with('status', 'Payment voided.');
    }
}
