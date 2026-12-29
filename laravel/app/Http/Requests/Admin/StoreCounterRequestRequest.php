<?php

namespace App\Http\Requests\Admin;

use App\Http\Requests\StoreDesignRequestRequest;
use App\Models\DesignRequest;

/** The team writes down a request for a customer on the phone, at the counter or at an exhibition. */
class StoreCounterRequestRequest extends StoreDesignRequestRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('create', DesignRequest::class);
    }

    public function rules(): array
    {
        return parent::rules() + ['is_test' => ['boolean']];
    }
}
