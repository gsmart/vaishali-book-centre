<?php

namespace App\Services;

use App\Contracts\Product;
use App\Enums\ProductType;
use App\Support\Uploads;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;

/** Saves a design, box or catalogue together with its photos, design types and generated code. */
class ProductSaver
{
    /**
     * @param  array<int, UploadedFile>  $images  extra photos to add
     * @param  array<int, int>  $removeImages  ids of extra photos to delete
     * @param  array<int, int>|null  $designTypes  null when the product has none (boxes)
     */
    public function save(Product&Model $product, ?UploadedFile $cover = null, array $images = [], array $removeImages = [], ?array $designTypes = null): void
    {
        $type = ProductType::of($product);
        $oldCover = null;

        if ($cover) {
            $oldCover = $product->{$type->coverColumn()};
            $product->{$type->coverColumn()} = $this->store($cover, $type);
        }

        DB::transaction(function () use ($product, $type, $images, $designTypes) {
            $this->saveWithCode($product, $type);

            if ($designTypes !== null) {
                $product->designTypes()->sync($designTypes);
            }

            foreach ($images as $image) {
                $product->images()->create(['path' => $this->store($image, $type)]);
            }
        });

        // Files go last: they cannot be rolled back.
        if ($removeImages) {
            $product->images()->whereKey($removeImages)->get()->each->delete();
        }
        Uploads::delete($oldCover);
    }

    private function store(UploadedFile $file, ProductType $type): string
    {
        return $type === ProductType::Design ? Uploads::storePreview($file, $type->folder()) : Uploads::store($file, $type->folder());
    }

    private function saveWithCode(Product&Model $product, ProductType $type): void
    {
        if (blank($product->code)) {
            // The generated code contains the id, which only exists after the first save.
            $product->code = 'TMP-'.uniqid();
            $product->save();
            $product->code = $type->code($product->id);

            if ($product->wasRecentlyCreated) {
                $product->slug = null; // rebuilt from the final code
            }
        }

        $product->save();
    }
}
