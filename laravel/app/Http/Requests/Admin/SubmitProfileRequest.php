<?php

namespace App\Http\Requests\Admin;

use App\Http\Requests\Admin\Concerns\ChecksProfile;
use Illuminate\Foundation\Http\FormRequest;

class SubmitProfileRequest extends FormRequest
{
    use ChecksProfile;

    public function authorize(): bool
    {
        return $this->user()->can('submit', $this->route('designer'));
    }

    public function rules(): array
    {
        return ['consent' => ['accepted']];
    }

    public function messages(): array
    {
        return ['consent.accepted' => 'Please tick the box to agree before sending.'];
    }
}
