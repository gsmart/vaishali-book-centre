<?php

namespace App\Http\Requests\Admin;

use App\Http\Requests\Admin\Concerns\ProductRules;
use App\Models\Catalogue;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CatalogueRequest extends FormRequest
{
    use ProductRules;

    public function authorize(): bool
    {
        $catalogue = $this->route('catalogue');

        return $catalogue instanceof Catalogue
            ? $this->user()->can('update', $catalogue)
            : $this->user()->can('create', Catalogue::class);
    }

    public function rules(): array
    {
        return $this->productRules() + [
            'code' => ['nullable', 'string', 'max:40', 'alpha_dash', Rule::unique('catalogues', 'code')->ignore($this->route('catalogue'))],
            'price' => ['nullable', 'decimal:0,2', 'min:0', 'max:1000000'],
            'sold_count' => ['nullable', 'integer', 'min:0', 'max:10000000'],
            'is_featured' => ['boolean'],
            'is_active' => ['boolean'],
        ];
    }

    /** @return array<string, mixed> */
    public function catalogueData(): array
    {
        return array_filter($this->safe()->only('code'), 'filled') + $this->safe()->only(['title', 'description', 'specifications']) + [
            'price_paise' => $this->priceInPaise(),
            'sold_count' => $this->integer('sold_count'),
            'is_featured' => $this->boolean('is_featured'),
            'is_active' => $this->boolean('is_active'),
        ];
    }
}
