<?php

namespace App\Http\Requests\Admin;

use App\Enums\LicenceType;
use Illuminate\Validation\Rule;

class QuoteRequest extends ManageRequest
{
    public function rules(): array
    {
        return [
            'price' => ['required', 'integer', 'min:1', 'max:100000000'],
            'advance_percent' => ['required', 'integer', 'between:0,100'],
            'commission_percent' => ['required', 'integer', 'between:0,100'],
            'days' => ['required', 'integer', 'between:1,365'],
            'revisions' => ['required', 'integer', 'between:0,20'],
            'licence' => ['required', Rule::enum(LicenceType::class)],
            'scope' => ['required', 'string', 'max:3000'],
            'deliverables' => ['required', 'string', 'max:500'],
            'terms' => ['nullable', 'string', 'max:3000'],
            'valid_until' => ['required', 'date_format:Y-m-d', 'after_or_equal:'.now(config('vbc.timezone'))->toDateString()],
        ];
    }

    /** @return array<string, mixed> */
    public function quoteData(): array
    {
        return $this->safe()->except('price') + ['price_paise' => $this->integer('price') * 100];
    }
}
