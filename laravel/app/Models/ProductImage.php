<?php

namespace App\Models;

use App\Support\Uploads;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/** An extra image of a design or catalogue. The main one is preview_image on the product. */
#[Fillable(['path'])]
class ProductImage extends Model
{
    protected static function booted(): void
    {
        static::deleted(fn (ProductImage $image) => Uploads::delete($image->path));
    }

    public function url(): string
    {
        return Uploads::url($this->path);
    }
}
