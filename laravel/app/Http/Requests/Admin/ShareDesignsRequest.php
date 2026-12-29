<?php

namespace App\Http\Requests\Admin;

class ShareDesignsRequest extends ManageRequest
{
    public function rules(): array
    {
        return [
            'files' => ['nullable', 'array'],
            'files.*' => ['integer'],
            'message' => ['nullable', 'string', 'max:2000'],
        ];
    }
}
