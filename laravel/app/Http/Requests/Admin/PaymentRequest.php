<?php

namespace App\Http\Requests\Admin;

use App\Enums\PaymentMethod;
use Illuminate\Validation\Rule;

class PaymentRequest extends ManageRequest
{
    public function rules(): array
    {
        return [
            'direction' => ['required', Rule::in(['received', 'returned'])],
            'amount' => ['required', 'numeric', 'decimal:0,2', 'min:1', 'max:100000000'],
            'method' => ['required', Rule::in(array_column(PaymentMethod::choices(), 'value'))],
            'reference' => ['nullable', 'string', 'max:120'],
            'paid_on' => ['required', 'date_format:Y-m-d', 'before_or_equal:'.now(config('vbc.timezone'))->toDateString()],
        ];
    }

    /** @return array{amount_paise: int, method: string, reference: ?string, paid_on: string} */
    public function paymentData(): array
    {
        $paise = (int) round($this->float('amount') * 100);

        return $this->safe()->only(['method', 'reference', 'paid_on']) + [
            'amount_paise' => $this->validated('direction') === 'returned' ? -$paise : $paise,
        ];
    }
}
