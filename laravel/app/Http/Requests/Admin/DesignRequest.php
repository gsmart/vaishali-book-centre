<?php

namespace App\Http\Requests\Admin;

use App\Enums\CategoryType;
use App\Enums\DesignStatus;
use App\Models\Design;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class DesignRequest extends FormRequest
{
    public function authorize(): bool
    {
        $design = $this->route('design');

        return $design instanceof Design
            ? $this->user()->can('update', $design)
            : $this->user()->can('create', Design::class);
    }

    public function rules(): array
    {
        $design = $this->route('design');

        return [
            'category_id' => ['required', 'integer', Rule::exists('categories', 'id')->where('type', CategoryType::Design->value)],
            'code' => ['nullable', 'string', 'max:40', 'alpha_dash', Rule::unique('designs', 'code')->ignore($design)],
            'title' => ['required', 'string', 'max:160'],
            'description' => ['nullable', 'string', 'max:5000'],
            'specifications' => ['nullable', 'string', 'max:5000'],
            'price' => ['required', 'decimal:0,2', 'min:0', 'max:1000000'],
            'preview_image' => ['nullable', 'image', 'max:4096'],
            'is_featured' => ['boolean'],
            // Only the owner may set a status directly; designers use "Submit for review".
            'status' => $this->user()->isAdmin()
                ? ['nullable', Rule::enum(DesignStatus::class)]
                : ['prohibited'],
        ];
    }

    /** @return array<string, mixed> */
    public function designData(): array
    {
        $data = $this->safe()->only(['category_id', 'code', 'title', 'description', 'specifications']);
        $data['price_paise'] = (int) round(((float) $this->input('price')) * 100);

        if ($this->user()->isAdmin()) {
            $data['is_featured'] = $this->boolean('is_featured');
        }

        return $data;
    }
}
