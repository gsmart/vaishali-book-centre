<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class QuoteDefaultsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->isAdmin();
    }

    public function rules(): array
    {
        return [
            'advance_percent' => ['required', 'integer', 'between:0,100'],
            'commission_percent' => ['required', 'integer', 'between:0,100'],
            'days' => ['required', 'integer', 'between:1,365'],
            'revisions' => ['required', 'integer', 'between:0,20'],
            'valid_days' => ['required', 'integer', 'between:1,90'],
            'terms' => ['nullable', 'string', 'max:3000'],
        ];
    }
}
