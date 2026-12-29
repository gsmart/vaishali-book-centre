<?php

namespace App\Http\Requests\Admin;

class VoidPaymentRequest extends ManageRequest
{
    public function rules(): array
    {
        return ['reason' => ['required', 'string', 'max:300']];
    }
}
