<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class MoveTrendingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->isAdmin();
    }

    public function rules(): array
    {
        return [
            'move' => ['required', Rule::in(['up', 'down'])],
        ];
    }

    /** -1 is one place up, +1 one place down. */
    public function step(): int
    {
        return $this->validated('move') === 'up' ? -1 : 1;
    }
}
