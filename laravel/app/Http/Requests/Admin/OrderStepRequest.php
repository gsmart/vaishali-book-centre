<?php

namespace App\Http\Requests\Admin;

use App\Enums\PaymentMethod;
use App\Models\Order;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** What the team does with an order: paid, cancel or refund. */
class OrderStepRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('manage', Order::class);
    }

    public function rules(): array
    {
        return $this->route('step') === 'paid'
            ? [
                'method' => ['required', Rule::in(array_column(PaymentMethod::choices(), 'value'))],
                'reference' => ['nullable', 'string', 'max:120'],
                'paid_on' => ['required', 'date_format:Y-m-d', 'before_or_equal:'.now(config('vbc.timezone'))->toDateString()],
            ]
            : ['note' => ['required', 'string', 'max:500']];
    }

    public function messages(): array
    {
        return ['note.required' => 'Please write a reason.'];
    }
}
