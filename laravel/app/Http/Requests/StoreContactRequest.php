<?php

namespace App\Http\Requests;

class StoreContactRequest extends StoreEnquiryRequest
{
    public function rules(): array
    {
        return ['message' => ['required', 'string', 'max:2000']] + parent::rules();
    }
}
