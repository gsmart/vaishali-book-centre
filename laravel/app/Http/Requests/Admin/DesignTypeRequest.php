<?php

namespace App\Http\Requests\Admin;

use App\Enums\Permission;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class DesignTypeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->hasPermission(Permission::Catalogues);
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:60', Rule::unique('design_types')->ignore($this->route('design_type'))],
            'sort_order' => ['sometimes', 'required', 'integer', 'min:0', 'max:9999'],
        ];
    }
}
