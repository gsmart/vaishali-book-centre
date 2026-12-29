<?php

namespace App\Http\Requests\Admin;

use App\Enums\CategoryType;
use App\Enums\DesignStatus;
use App\Enums\LicenceType;
use App\Enums\Permission;
use App\Http\Requests\Admin\Concerns\ProductRules;
use App\Models\Design;
use App\Rules\NoContactDetails;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class DesignRequest extends FormRequest
{
    use ProductRules;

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

        $rules = $this->productRules();

        if (! $this->user()->isTeam()) {
            foreach (['title', 'description', 'specifications'] as $field) {
                $rules[$field][] = new NoContactDetails;
            }
        }

        return $rules + [
            'category_id' => ['required', 'integer', Rule::exists('categories', 'id')->where('type', CategoryType::Design->value)],
            'code' => ['nullable', 'string', 'max:40', 'alpha_dash', Rule::unique('designs', 'code')->ignore($design)],
            'price' => ['required', 'decimal:0,2', 'min:0', 'max:1000000'],
            'sold_count' => ['nullable', 'integer', 'min:0', 'max:10000000'],
            'is_featured' => ['boolean'],
            'licence' => ['nullable', Rule::enum(LicenceType::class)],
            'is_members_only' => ['boolean'],
            // Only the team may set a status directly; designers use "Submit for review".
            'status' => $this->user()->hasPermission(Permission::Designs)
                ? ['nullable', Rule::enum(DesignStatus::class)]
                : ['prohibited'],
        ];
    }

    /** @return array<string, mixed> */
    public function designData(): array
    {
        $data = $this->safe()->only(['category_id', 'code', 'title', 'description', 'specifications', 'licence', 'is_members_only']);
        $data['price_paise'] = $this->priceInPaise();

        if ($this->user()->hasPermission(Permission::Designs)) {
            $data['is_featured'] = $this->boolean('is_featured');
            if ($this->has('sold_count')) {
                $data['sold_count'] = $this->integer('sold_count');
            }
        }

        return $data;
    }
}
