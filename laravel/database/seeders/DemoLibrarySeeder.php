<?php

namespace Database\Seeders;

use App\Enums\CategoryType;
use App\Enums\PlanScope;
use App\Models\AccessPlan;
use App\Models\Category;
use App\Models\DigitalTitle;
use App\Services\TitlePages;
use Illuminate\Database\Seeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;

/**
 * Demo digital catalogues and plans until the real ones arrive: php artisan db:seed --class=DemoLibrarySeeder
 * The titles are marked as demo and are never made in production. All prices are examples.
 */
class DemoLibrarySeeder extends Seeder
{
    private const TITLES = [
        ['Demo Bridal Collection', 'Bridal', false, 250000, ['01_earrings', '02_ring', '03_fine_jewellery_display.jpg', '04_open_catalogue', '08_earrings_detail', '09_catalogue_stack', '02_ring', '01_earrings']],
        ['Demo Antique Designs', 'Antique', false, 180000, ['09_catalogue_stack', '03_fine_jewellery_display.jpg', '08_earrings_detail', '01_earrings', '04_open_catalogue', '02_ring']],
        ['Demo Archive Catalogue', null, true, 0, ['04_open_catalogue', '02_ring', '09_catalogue_stack', '01_earrings']],
    ];

    public function run(TitlePages $pages): void
    {
        if (app()->isProduction()) {
            $this->command?->warn('Skipping the demo library in production.');

            return;
        }

        foreach (self::TITLES as [$name, $collection, $free, $price, $photos]) {
            if (DigitalTitle::where('title', $name)->exists()) {
                continue;
            }

            $title = new DigitalTitle([
                'title' => $name, 'edition' => 'Sample edition', 'is_free' => $free, 'price_paise' => $price, 'preview_pages' => $free ? null : '1-3',
                'description' => 'Demo text. The real title, text and pages come from VBC.',
                'category_id' => $collection ? $this->collection($collection)->id : null,
                'rights_note' => 'Demo only, made from photos of this website', 'is_active' => true,
            ]);
            $title->forceFill(['is_demo' => true, 'rights_cleared_at' => now()])->save();

            $pdf = tempnam(sys_get_temp_dir(), 'vbc');
            File::put($pdf, $this->pdf($name, $photos));
            $pages->replacePdf($title, new UploadedFile($pdf, 'demo.pdf', 'application/pdf', null, true));
            File::delete($pdf);

            while ($title->pages_ready < $title->pages_total) {
                $pages->prepareNext($title);
            }
        }

        foreach ([
            ['Bridal Collection Pass', PlanScope::Collection, 'Bridal', 500000, 3, false],
            ['Digital Library, one year', PlanScope::Library, null, 1500000, 12, true],
            ['Design Vault Membership', PlanScope::Vault, null, 800000, 12, false],
        ] as $i => [$name, $scope, $collection, $price, $months, $vault]) {
            AccessPlan::firstOrCreate(['name' => $name], [
                'description' => 'Sample plan. VBC decides the price and period.', 'scope' => $scope,
                'category_id' => $collection ? $this->collection($collection)->id : null,
                'price_paise' => $price, 'months' => $months, 'includes_vault' => $vault, 'is_active' => true, 'sort_order' => $i,
            ]);
        }
    }

    private function collection(string $name): Category
    {
        return Category::firstOrCreate(['type' => CategoryType::Title, 'name' => $name], ['is_active' => true]);
    }

    /**
     * A small PDF with one photo on each A4 page.
     *
     * @param  array<int, string>  $photos
     */
    private function pdf(string $name, array $photos): string
    {
        $objects = [1 => '<< /Type /Catalog /Pages 2 0 R >>', 3 => '<< /Type /Font /Subtype /Type1 /BaseFont /Times-Roman >>'];
        $kids = [];

        foreach ($photos as $i => $photo) {
            $image = imagecreatefromwebp(public_path("theme/media/trending/{$photo}.webp"));
            ob_start();
            imagejpeg($image, null, 85);
            $jpeg = ob_get_clean();
            [$width, $height] = [imagesx($image), imagesy($image)];
            $scale = min(475 / $width, 600 / $height);
            [$w, $h] = [$width * $scale, $height * $scale];
            $draw = sprintf("q %.2F 0 0 %.2F %.2F %.2F cm /Photo Do Q\nBT /F 22 Tf 60 770 Td (%s) Tj ET\nBT /F 13 Tf 60 50 Td (Sample page %d) Tj ET", $w, $h, (595 - $w) / 2, 400 - $h / 2, $name, $i + 1);

            $first = 4 + $i * 3;
            $kids[] = "{$first} 0 R";
            $objects[$first] = sprintf('<< /Type /Page /Parent 2 0 R /MediaBox [0 0 595 842] /Resources << /Font << /F 3 0 R >> /XObject << /Photo %d 0 R >> >> /Contents %d 0 R >>', $first + 1, $first + 2);
            $objects[$first + 1] = "<< /Type /XObject /Subtype /Image /Width {$width} /Height {$height} /ColorSpace /DeviceRGB /BitsPerComponent 8 /Filter /DCTDecode /Length ".strlen($jpeg)." >>\nstream\n{$jpeg}\nendstream";
            $objects[$first + 2] = '<< /Length '.strlen($draw)." >>\nstream\n{$draw}\nendstream";
        }

        $objects[2] = '<< /Type /Pages /Kids ['.implode(' ', $kids).'] /Count '.count($kids).' >>';
        ksort($objects);
        $pdf = "%PDF-1.4\n";
        $table = "0000000000 65535 f \n";

        foreach ($objects as $number => $body) {
            $table .= sprintf("%010d 00000 n \n", strlen($pdf));
            $pdf .= "{$number} 0 obj\n{$body}\nendobj\n";
        }

        $size = count($objects) + 1;

        return $pdf."xref\n0 {$size}\n{$table}trailer\n<< /Size {$size} /Root 1 0 R >>\nstartxref\n".strlen($pdf)."\n%%EOF\n";
    }
}
