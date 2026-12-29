<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class RejectDesignRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('review', $this->route('design'));
    }

    public function rules(): array
    {
        return [
            'review_note' => ['required', 'string', 'max:2000'],
        ];
    }
}
