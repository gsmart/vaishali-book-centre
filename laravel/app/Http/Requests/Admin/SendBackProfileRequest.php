<?php

namespace App\Http\Requests\Admin;

use App\Enums\ProfileStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SendBackProfileRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('review', $this->route('designer'));
    }

    public function rules(): array
    {
        return [
            'decision' => ['required', Rule::in([ProfileStatus::Changes->value, ProfileStatus::Rejected->value])],
            'review_note' => ['required', 'string', 'max:2000'],
        ];
    }
}
