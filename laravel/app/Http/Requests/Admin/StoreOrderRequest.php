<?php

namespace App\Http\Requests\Admin;

use App\Contracts\Sellable;
use App\Enums\PaymentMethod;
use App\Models\AccessPlan;
use App\Models\DigitalTitle;
use App\Models\Order;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/** An order the team adds: paid outside the website, or free access with a reason. */
class StoreOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('manage', Order::class);
    }

    public function rules(): array
    {
        return [
            'email' => ['required', 'email', Rule::exists('users', 'email')],
            'item' => ['required', 'string', 'regex:/^(title|plan)-\d+$/'],
            'months' => ['required', 'integer', 'min:1', 'max:120'],
            'amount' => ['required', 'decimal:0,2', 'min:0', 'max:1000000'],
            'method' => ['nullable', Rule::in(array_column(PaymentMethod::choices(), 'value'))],
            'reference' => ['nullable', 'string', 'max:120'],
            'paid_on' => ['nullable', 'date_format:Y-m-d', 'before_or_equal:'.now(config('vbc.timezone'))->toDateString()],
            'note' => ['nullable', 'string', 'max:500'],
            'is_test' => ['boolean'],
        ];
    }

    public function after(): array
    {
        return [function (Validator $validator) {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            $this->item() ?? $validator->errors()->add('item', 'Choose what the customer gets.');
            $this->paise() && ! $this->filled('method') && $validator->errors()->add('method', 'Choose how the customer paid.');
            $this->paise() || $this->filled('note') || $validator->errors()->add('note', 'Write why this access is free.');
        }];
    }

    public function messages(): array
    {
        return ['email.exists' => 'No account has this email. Add the customer under People first.'];
    }

    public function customer(): User
    {
        return User::where('email', $this->validated('email'))->firstOrFail();
    }

    public function item(): (Sellable&Model)|null
    {
        [$type, $id] = explode('-', $this->string('item'));

        return $type === 'title' ? DigitalTitle::where('is_free', false)->find($id) : AccessPlan::find($id);
    }

    public function paise(): int
    {
        return (int) round($this->float('amount') * 100);
    }
}
