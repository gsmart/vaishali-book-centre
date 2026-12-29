<?php

namespace App\Http\Requests\Admin;

use App\Enums\CategoryType;
use App\Models\Category;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class CategoryRequest extends FormRequest
{
    public function authorize(): bool
    {
        // On update the type cannot change; on create the user must manage the chosen type.
        $category = $this->route('category');

        if ($category instanceof Category) {
            return $this->user()->can('update', $category);
        }

        $type = CategoryType::tryFrom((string) $this->input('type'));

        return $type !== null && $this->user()->can('create', [Category::class, $type]);
    }

    public function rules(): array
    {
        $category = $this->route('category');
        $type = $category instanceof Category ? $category->type : CategoryType::tryFrom((string) $this->input('type'));

        return [
            'type' => $category ? ['prohibited'] : ['required', Rule::enum(CategoryType::class)],
            'name' => ['required', 'string', 'max:120'],
            'slug' => [
                'nullable', 'string', 'max:140', 'alpha_dash',
                Rule::unique('categories', 'slug')->where('type', $type?->value)->ignore($category),
            ],
            'parent_id' => ['nullable', 'integer', Rule::exists('categories', 'id')->where('type', $type?->value)],
            'description' => ['nullable', 'string', 'max:2000'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:9999'],
            'is_active' => ['boolean'],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator) {
                $category = $this->route('category');
                if ($category && (int) $this->input('parent_id') === $category->id) {
                    $validator->errors()->add('parent_id', 'A category cannot be its own parent.');
                }
            },
        ];
    }

    /** @return array<string, mixed> */
    public function categoryData(): array
    {
        $data = $this->safe()->except('type');
        $data['is_active'] = $this->boolean('is_active');
        $data['sort_order'] = (int) ($data['sort_order'] ?? 0);

        return $data;
    }
}
