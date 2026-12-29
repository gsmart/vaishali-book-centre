<?php

namespace App\Http\Requests\Admin;

use App\Enums\AccountStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UserStatusRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('suspend', $this->route('user'));
    }

    public function rules(): array
    {
        return [
            'status' => ['required', Rule::enum(AccountStatus::class)],
            'note' => ['nullable', 'string', 'max:1000'],
        ];
    }
}
