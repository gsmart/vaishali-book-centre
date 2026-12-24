<?php

namespace App\Http\Requests\Admin;

use App\Enums\CategoryType;
use App\Models\Box;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class BoxRequest extends FormRequest
{
    public function authorize(): bool
    {
        $box = $this->route('box');

        return $box instanceof Box
            ? $this->user()->can('update', $box)
            : $this->user()->can('create', Box::class);
    }

    public function rules(): array
    {
        return [
            'category_id' => ['required', 'integer', Rule::exists('categories', 'id')->where('type', CategoryType::Box->value)],
            'code' => ['nullable', 'string', 'max:40', 'alpha_dash', Rule::unique('boxes', 'code')->ignore($this->route('box'))],
            'name' => ['required', 'string', 'max:160'],
            'description' => ['nullable', 'string', 'max:5000'],
            'specifications' => ['nullable', 'string', 'max:5000'],
            'material' => ['nullable', 'string', 'max:160'],
            'sizes' => ['nullable', 'string', 'max:255'],
            'colours' => ['nullable', 'string', 'max:255'],
            'image' => ['nullable', 'image', 'max:4096'],
            'is_featured' => ['boolean'],
            'is_active' => ['boolean'],
        ];
    }

    /** @return array<string, mixed> */
    public function boxData(): array
    {
        $data = $this->safe()->except(['image']);
        $data['is_featured'] = $this->boolean('is_featured');
        $data['is_active'] = $this->boolean('is_active');

        return $data;
    }
}
