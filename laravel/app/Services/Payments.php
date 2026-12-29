<?php

namespace App\Services;

use App\Models\Activity;
use App\Models\DesignRequest;
use App\Models\Payment;
use App\Models\User;
use App\Support\Money;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** Money written down by the team. Nothing here charges a customer. */
class Payments
{
    /** @param  array{amount_paise: int, method: string, reference: ?string, paid_on: string}  $data  a negative amount was returned */
    public function record(DesignRequest $request, array $data, User $by): Payment
    {
        return DB::transaction(function () use ($request, $data, $by) {
            $this->lock($request);

            if ($request->paidPaise() + $data['amount_paise'] < 0) {
                throw ValidationException::withMessages(['amount' => 'You cannot return more than was received: '.Money::format($request->paidPaise()).'.']);
            }

            $payment = $request->payments()->create($data + ['recorded_by' => $by->id]);
            $verb = $payment->amount_paise < 0 ? 'Returned' : 'Received';
            $this->log($request, "{$verb} ".Money::format(abs($payment->amount_paise))." ({$payment->method->label()})", $payment->reference);

            return $payment;
        });
    }

    public function void(Payment $payment, string $reason): void
    {
        DB::transaction(function () use ($payment, $reason) {
            $request = $payment->payable;
            $this->lock($request);

            if ($payment->fresh()->voided_at) {
                return;
            }

            if ($request->paidPaise() - $payment->amount_paise < 0) {
                throw ValidationException::withMessages(['amount' => 'Void the returned payment first.']);
            }

            $payment->forceFill(['voided_at' => now()])->save();
            $this->log($request, 'Payment of '.Money::format($payment->amount_paise).' voided', $reason);
        });
    }

    private function lock(DesignRequest $request): void
    {
        DesignRequest::lockForUpdate()->findOrFail($request->id);
        $request->load('payments');
    }

    private function log(DesignRequest $request, string $what, ?string $note): void
    {
        Activity::record("{$request->code()}: {$what}", $request, $note);
    }
}
