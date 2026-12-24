<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

/** An extra image of a design or catalogue. The main one is preview_image on the product. */
#[Fillable(['path'])]
class ProductImage extends Model
{
    protected static function booted(): void
    {
        static::deleted(fn (ProductImage $image) => Storage::disk(config('filesystems.uploads'))->delete($image->path));
    }

    public function url(): string
    {
        return Storage::disk(config('filesystems.uploads'))->url($this->path);
    }
}
