<?php

namespace App\Http\Requests\Admin;

use App\Enums\CategoryType;
use App\Enums\Permission;
use App\Enums\PlanScope;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AccessPlanRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->hasPermission(Permission::Sales);
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:500'],
            'scope' => ['required', Rule::enum(PlanScope::class)],
            'category_id' => [
                'nullable', 'required_if:scope,'.PlanScope::Collection->value, 'integer',
                Rule::exists('categories', 'id')->where('type', CategoryType::Title->value),
            ],
            'includes_vault' => ['boolean'],
            'price' => ['required', 'decimal:0,2', 'min:1', 'max:1000000'],
            'months' => ['required', 'integer', 'min:1', 'max:120'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:9999'],
            'is_active' => ['boolean'],
        ];
    }

    public function messages(): array
    {
        return ['category_id.required_if' => 'Choose the collection this plan opens.'];
    }

    /** @return array<string, mixed> */
    public function planData(): array
    {
        return $this->safe()->only(['name', 'description', 'scope', 'months']) + [
            'category_id' => $this->enum('scope', PlanScope::class) === PlanScope::Collection ? $this->integer('category_id') : null,
            'includes_vault' => $this->boolean('includes_vault'),
            'price_paise' => (int) round($this->float('price') * 100),
            'sort_order' => $this->integer('sort_order'),
            'is_active' => $this->boolean('is_active'),
        ];
    }
}
