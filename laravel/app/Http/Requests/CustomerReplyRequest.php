<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** What a customer can do on the private page of their request. Having the link is the permission. */
class CustomerReplyRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $accepts = $this->input('action') === 'accept';

        return [
            'action' => ['required', Rule::in(['accept', 'changes', 'approve', 'message'])],
            'version' => $accepts ? ['required', Rule::in([$this->route('designRequest')->quoteVersion()])] : ['exclude'],
            'accepted_name' => $accepts ? ['required', 'string', 'max:120'] : ['exclude'],
            'agree' => $accepts ? ['accepted'] : ['exclude'],
            'body' => ['required_if:action,changes,message', 'nullable', 'string', 'max:2000'],
        ];
    }

    public function messages(): array
    {
        return [
            'version.in' => 'The quote was changed after you opened this page. Please read it again before accepting.',
            'accepted_name.required' => 'Please write your name to accept the quote.',
            'agree.accepted' => 'Please tick the box to accept the quote.',
            'body.required_if' => 'Please write your message.',
        ];
    }
}
