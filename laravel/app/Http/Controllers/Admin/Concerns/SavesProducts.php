<?php

namespace App\Http\Controllers\Admin\Concerns;

use App\Models\Catalogue;
use App\Models\Design;
use App\Models\DesignType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/** Saves the parts of a product form that designs and catalogues share. */
trait SavesProducts
{
    protected function saveProduct(Design|Catalogue $product, FormRequest $request, string $folder, string $codeFormat): void
    {
        $oldCover = null;

        if ($request->hasFile('preview_image')) {
            $oldCover = $product->preview_image;
            $product->preview_image = $request->file('preview_image')->store($folder, config('filesystems.uploads'));
        }

        DB::transaction(function () use ($product, $request, $folder, $codeFormat) {
            if (blank($product->code)) {
                // The generated code contains the id, which only exists after the first save.
                $product->code = 'TMP-'.uniqid();
                $product->save();
                $product->code = sprintf($codeFormat, $product->id);
                if ($product->wasRecentlyCreated) {
                    $product->slug = null; // rebuilt from the final code
                }
            }
            $product->save();

            $product->designTypes()->sync($request->validated('design_types') ?? []);

            foreach ($request->file('images', []) as $image) {
                $product->images()->create(['path' => $image->store($folder, config('filesystems.uploads'))]);
            }
        });

        // Files go last: they cannot be rolled back.
        $product->images()->whereKey($request->validated('remove_images') ?? [])->get()->each->delete();
        $product::deleteUpload($oldCover);
    }

    /** Active design types, plus any hidden one the product already uses. */
    protected function designTypeOptions(Design|Catalogue|null $product = null): Collection
    {
        return DesignType::active()->ordered()->get()
            ->merge($product?->exists ? $product->designTypes : [])
            ->unique('id')->values();
    }
}
