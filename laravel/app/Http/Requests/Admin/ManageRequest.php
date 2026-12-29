<?php

namespace App\Http\Requests\Admin;

use App\Models\DesignRequest;
use Illuminate\Foundation\Http\FormRequest;

/** Base for what only the team can do with a design request. */
abstract class ManageRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('manage', $this->designRequest());
    }

    protected function designRequest(): DesignRequest
    {
        return $this->route('designRequest');
    }
}
