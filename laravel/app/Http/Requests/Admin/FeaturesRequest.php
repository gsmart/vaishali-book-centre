<?php

namespace App\Http\Requests\Admin;

use App\Enums\Feature;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class FeaturesRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->isAdmin();
    }

    public function rules(): array
    {
        $rules = ['enquiry_email' => ['nullable', 'email', 'max:255']];

        foreach (Feature::cases() as $feature) {
            $rules["features.{$feature->value}"] = ['sometimes', Rule::in(array_column($feature->modes(), 'value'))];
        }

        return $rules;
    }
}
