<?php

namespace App\Http\Requests\Admin;

use App\Enums\Permission;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AccessGrantRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->hasPermission(Permission::Sales);
    }

    public function rules(): array
    {
        return [
            'action' => ['required', Rule::in(['end', 'stop', 'resume'])],
            'ends_on' => ['exclude_unless:action,end', 'required', 'date_format:Y-m-d', 'after:'.$this->route('grant')->starts_at->local('Y-m-d'), 'before:2100-01-01'],
            'note' => ['required', 'string', 'max:500'],
        ];
    }

    public function messages(): array
    {
        return ['note.required' => 'Please write a reason.'];
    }
}
