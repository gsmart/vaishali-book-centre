<?php

namespace App\Http\Requests\Admin;

use App\Enums\RequestStep;

class RequestStepRequest extends ManageRequest
{
    public function rules(): array
    {
        return ['note' => [$this->route('step')->needsNote() ? 'required' : 'nullable', 'string', 'max:1000']];
    }

    public function messages(): array
    {
        return ['note.required' => match ($this->route('step')) {
            RequestStep::Changes => 'Write what should be changed.',
            RequestStep::Cancel => 'Write why it is cancelled.',
            default => 'Write how the customer agreed, for example "By phone".',
        }];
    }
}
