<?php

namespace Database\Seeders;

use App\Enums\CategoryType;
use App\Enums\ProfileStatus;
use App\Models\Category;
use App\Models\Design;
use App\Models\User;
use App\Services\DesignerProfiles;
use App\Services\ProductSaver;
use Illuminate\Database\Seeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;

/**
 * Demo designers until the real ones arrive: php artisan db:seed --class=DemoDesignersSeeder
 * They are marked as demo, so visitors never see them, and are never made in production.
 */
class DemoDesignersSeeder extends Seeder
{
    /** The theme's file names do not match what the photos show. */
    private const DESIGNERS = [
        ['Demo Bridal Designer', 'Bridal necklace sets', ['sketching', 'rendering'], ['bridal', 'polki'], ['Necklaces', 'Earrings'], ['product/jewellery-2', 'product/jewellery-1', 'trending/03_fine_jewellery_display.jpg', 'product/jewellery-4'], ProfileStatus::Approved],
        ['Demo CAD Designer', 'Rings ready for casting', ['cad', 'rendering'], ['contemporary', 'minimal'], ['Rings', 'Pendants'], ['trending/01_earrings', 'trending/08_earrings_detail', 'trending/04_open_catalogue'], ProfileStatus::Approved],
        ['Demo Temple Designer', 'Temple and antique jewellery', ['sketching'], ['temple', 'antique', 'traditional'], ['Necklaces', 'Bracelets'], ['trending/09_catalogue_stack', 'product/jewellery-2'], ProfileStatus::Approved],
        ['Demo New Applicant', 'Lightweight everyday earrings', ['cad'], ['minimal'], ['Earrings'], ['trending/02_ring', 'product/jewellery-3'], ProfileStatus::Waiting],
    ];

    public function run(DesignerProfiles $profiles): void
    {
        if (app()->isProduction()) {
            $this->command?->warn('Skipping demo designers in production.');

            return;
        }

        $owner = User::where('role', 'admin')->firstOrFail();
        $categories = Category::ofType(CategoryType::Design)->pluck('id', 'name');
        Mail::fake(); // no approval emails for people who do not exist

        foreach (self::DESIGNERS as $i => [$name, $speciality, $skills, $styles, $types, $photos, $status]) {
            $email = 'demo.designer'.($i + 1).'@example.com';

            if (User::where('email', $email)->exists()) {
                continue;
            }

            $user = User::factory()->designer()->create(['name' => $name, 'email' => $email]);
            $profile = $user->designerProfile()->firstOrFail();
            $profile->forceFill(['is_demo' => true])->save();
            $types = $categories->only($types)->values();

            $profiles->save($profile, [
                'specialisation' => $speciality,
                'about' => "Demo text. This is where the designer describes their work, their training and the pieces they enjoy making.\n\nThe real text comes from the designer and is checked by VBC.",
                'experience_years' => 5 + $i * 4,
                'project_types' => 'Single pieces, matching sets',
                'skills' => $skills, 'styles' => $styles, 'jewellery_types' => $types->all(),
                'price_from_paise' => 500000 * ($i + 1), 'price_to_paise' => $i === 2 ? null : 2500000 * ($i + 1),
            ], array_map($this->photo(...), $photos), [], $user);

            $profiles->submit($profile, $user);

            if ($status !== ProfileStatus::Approved || $types->isEmpty()) {
                continue;
            }

            $profiles->approve($profile, $owner);
            $design = Design::factory()->approved()->make([
                'designer_id' => $user->id, 'category_id' => $types->first(), 'title' => "Demo design {$profile->id}", 'code' => null,
            ]);
            app(ProductSaver::class)->save($design, $this->photo($photos[0]));
        }
    }

    private function photo(string $name): UploadedFile
    {
        return new UploadedFile(public_path("theme/media/{$name}.webp"), 'demo.webp', 'image/webp', null, true);
    }
}
