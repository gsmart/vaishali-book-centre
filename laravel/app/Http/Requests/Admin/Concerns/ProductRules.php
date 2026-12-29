<?php

namespace App\Http\Requests\Admin\Concerns;

/** Fields that the design and catalogue forms share. */
trait ProductRules
{
    /** @return array<string, array<int, mixed>> */
    protected function productRules(): array
    {
        return [
            'title' => ['required', 'string', 'max:160'],
            'description' => ['nullable', 'string', 'max:5000'],
            'specifications' => ['nullable', 'string', 'max:5000'],
            'preview_image' => ['nullable', 'image', 'max:4096'],
            'images' => ['nullable', 'array', 'max:10'],
            'images.*' => ['image', 'max:4096'],
            'remove_images' => ['nullable', 'array'],
            'remove_images.*' => ['integer'],
            'design_types' => ['nullable', 'array'],
            'design_types.*' => ['integer', 'exists:design_types,id'],
        ];
    }

    /** @return array<string, mixed> named arguments for App\Services\ProductSaver::save() */
    public function productFiles(): array
    {
        return [
            'cover' => $this->file('preview_image'),
            'images' => $this->file('images', []),
            'removeImages' => $this->validated('remove_images') ?? [],
            'designTypes' => $this->validated('design_types') ?? [],
        ];
    }

    protected function priceInPaise(): int
    {
        return (int) round(((float) $this->input('price')) * 100);
    }
}
