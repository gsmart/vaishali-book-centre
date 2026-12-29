<?php

namespace App\Http\Requests\Admin;

use App\Enums\ProfileStatus;
use App\Http\Requests\Admin\Concerns\ChecksProfile;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ApproveProfileRequest extends FormRequest
{
    use ChecksProfile;

    public function authorize(): bool
    {
        return $this->user()->can('review', $this->route('designer'));
    }

    public function rules(): array
    {
        $profile = $this->route('designer');

        return [
            'version' => ['required', Rule::in([$profile->version()])],
            'consent' => $profile->consented_at ? [] : ['accepted'],
            // Approving something the designer did not send needs a reason.
            'note' => [$profile->status === ProfileStatus::Waiting ? 'nullable' : 'required', 'string', 'max:1000'],
        ];
    }

    public function messages(): array
    {
        return [
            'version.in' => 'This profile was changed after you opened it. Please check it again before approving.',
            'consent.accepted' => 'Please confirm that the designer agreed to be shown on the site.',
            'note.required' => 'Please write why you are approving it before the designer sent it.',
        ];
    }
}
