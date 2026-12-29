<?php

namespace App\Http\Requests\Admin;

use App\Models\DesignRequestMessage;
use App\Rules\NoContactDetails;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** The team writes to the customer or the designer; the designer writes to the team. */
class RequestMessageRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('view', $this->route('designRequest'));
    }

    public function rules(): array
    {
        $isTeam = $this->user()->isTeam();

        return [
            'thread' => ['required', Rule::in($isTeam ? [DesignRequestMessage::CUSTOMER, DesignRequestMessage::DESIGNER] : [DesignRequestMessage::DESIGNER])],
            'body' => ['required', 'string', 'max:2000', ...($isTeam ? [] : [new NoContactDetails])],
        ];
    }
}
