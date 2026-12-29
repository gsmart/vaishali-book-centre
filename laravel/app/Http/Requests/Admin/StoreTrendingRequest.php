<?php

namespace App\Http\Requests\Admin;

use App\Contracts\Product;
use App\Enums\Permission;
use App\Enums\ProductType;
use App\Services\TrendingProducts;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreTrendingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->hasPermission(Permission::Website);
    }

    public function rules(): array
    {
        return [
            'type' => ['required', Rule::enum(ProductType::class)],
            'id' => ['required', 'integer'],
        ];
    }

    /** @return array<int, callable> */
    public function after(TrendingProducts $trending): array
    {
        return [
            fn (Validator $validator) => $trending->isFull()
                && $validator->errors()->add('id', 'You can choose up to '.TrendingProducts::MAX.' products. Remove one first.'),
        ];
    }

    /** Only products visitors can see. */
    public function product(): Product&Model
    {
        return $this->enum('type', ProductType::class)->published()->findOrFail($this->integer('id'));
    }
}
