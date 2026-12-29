<?php

namespace Tests\Feature\Support;

use App\Models\Category;
use App\Models\Design;
use App\Models\User;
use App\Support\PreviewImage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class PreviewImageTest extends TestCase
{
    use RefreshDatabase;

    private function photo(int $width, int $height, int $grey): UploadedFile
    {
        $image = imagecreatetruecolor($width, $height);
        imagefill($image, 0, 0, imagecolorallocate($image, $grey, $grey, $grey));
        ob_start();
        imagepng($image);

        return UploadedFile::fake()->createWithContent('photo.png', (string) ob_get_clean());
    }

    /** @return array<string, array{0: int}> */
    public static function backgrounds(): array
    {
        return ['white' => [255], 'middle grey' => [128], 'black' => [0]];
    }

    #[DataProvider('backgrounds')]
    public function test_preview_is_small_and_the_mark_is_visible_in_every_quarter(int $grey): void
    {
        $preview = imagecreatefromstring(PreviewImage::make($this->photo(2400, 1600, $grey)));

        $this->assertSame([1000, 667], [imagesx($preview), imagesy($preview)]);

        foreach ([[0, 0], [500, 0], [0, 333], [500, 333]] as [$left, $top]) {
            $marked = 0;
            for ($x = $left; $x < $left + 500; $x += 5) {
                for ($y = $top; $y < $top + 333; $y += 5) {
                    $marked += abs((imagecolorat($preview, $x, $y) & 0xFF) - $grey) > 25 ? 1 : 0;
                }
            }
            $this->assertGreaterThan(200, $marked, "No visible mark in the quarter at {$left},{$top}");
        }
    }

    public function test_every_stored_design_photo_is_a_reduced_copy(): void
    {
        Storage::fake('public');
        $this->actingAs(User::factory()->approvedDesigner()->create())->post('/admin/designs', [
            'category_id' => Category::factory()->design()->create()->id, 'title' => 'Ring', 'price' => '100',
            'preview_image' => $this->photo(1500, 1500, 200), 'images' => [$this->photo(1500, 1500, 90)],
        ])->assertSessionHasNoErrors();

        $design = Design::sole();
        $paths = [$design->preview_image, $design->images()->sole()->path];
        $this->assertEqualsCanonicalizing($paths, Storage::disk('public')->allFiles());
        foreach ($paths as $path) {
            $this->assertSame(1000, getimagesizefromstring(Storage::disk('public')->get($path))[0]);
        }
    }

    public function test_damaged_photo_gives_a_message_and_stores_nothing(): void
    {
        Storage::fake('public');
        $damaged = UploadedFile::fake()->createWithContent('photo.png', substr($this->photo(300, 300, 90)->getContent(), 0, 60));

        $this->actingAs(User::factory()->admin()->create())->post('/admin/designs', [
            'category_id' => Category::factory()->design()->create()->id, 'title' => 'Ring', 'price' => '100', 'preview_image' => $damaged,
        ])->assertSessionHasErrors('preview_image');

        $this->assertDatabaseCount('designs', 0);
        $this->assertSame([], Storage::disk('public')->allFiles());
    }
}
