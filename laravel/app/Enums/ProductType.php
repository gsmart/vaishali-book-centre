<?php

namespace App\Enums;

use App\Contracts\Product;
use App\Models\Box;
use App\Models\Catalogue;
use App\Models\Design;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/** The kinds of product. The value is also the short name stored in morph columns. */
enum ProductType: string
{
    case Catalogue = 'catalogue';
    case Design = 'design';
    case Box = 'box';

    public static function of(Product&Model $product): self
    {
        return self::from($product->getMorphClass());
    }

    /** @return array<string, class-string<Product>> */
    public static function morphMap(): array
    {
        return array_combine(array_column(self::cases(), 'value'), array_map(fn (self $type) => $type->model(), self::cases()));
    }

    /** @return class-string<Product> */
    public function model(): string
    {
        return match ($this) {
            self::Catalogue => Catalogue::class,
            self::Design => Design::class,
            self::Box => Box::class,
        };
    }

    public function label(): string
    {
        return match ($this) {
            self::Catalogue => 'Catalogue',
            self::Design => 'Designs',
            self::Box => 'Boxes',
        };
    }

    /** Generated product codes, e.g. VBC-C-0001. */
    public function code(int $id): string
    {
        return sprintf('VBC-%s-%04d', strtoupper($this->value[0]), $id);
    }

    /** Folder on the uploads disk. */
    public function folder(): string
    {
        return match ($this) {
            self::Catalogue => 'catalogues',
            self::Design => 'designs/previews',
            self::Box => 'boxes',
        };
    }

    /** Column that holds the main photo. */
    public function coverColumn(): string
    {
        return $this === self::Box ? 'image' : 'preview_image';
    }

    /** What visitors can see, best first. */
    public function published(): Builder
    {
        return $this->model()::query()->published()->ranked();
    }
}
