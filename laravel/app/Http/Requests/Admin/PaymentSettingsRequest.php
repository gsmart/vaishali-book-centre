<?php

namespace App\Http\Requests\Admin;

use App\Enums\PaymentDriver;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PaymentSettingsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->isAdmin();
    }

    public function rules(): array
    {
        return [
            'driver' => ['required', Rule::enum(PaymentDriver::class)],
            'instructions' => ['nullable', 'string', 'max:2000'],
        ];
    }
}
