<?php

namespace Tests\Feature\Admin;

use App\Enums\CategoryType;
use App\Enums\Permission;
use App\Models\AccessPlan;
use App\Models\Category;
use App\Models\DigitalTitle;
use App\Models\Order;
use App\Models\User;
use App\Support\PageList;
use App\Support\PdfFile;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class DigitalTitleTest extends TestCase
{
    use RefreshDatabase;

    private const FORM = [
        'title' => 'Bridal Book', 'price' => 2500, 'months' => 12, 'preview_pages' => '1-2',
        'rights_cleared' => 1, 'rights_note' => 'Letter of 2 January', 'is_active' => 1,
    ];

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        $this->actingAs(User::factory()->staff(Permission::Catalogues)->create());
    }

    /** The smallest PDF with $pages empty pages. */
    private function pdf(int $pages): UploadedFile
    {
        $kids = implode(' ', array_map(fn (int $i) => ($i + 2).' 0 R', range(1, $pages)));
        $body = "%PDF-1.4\n1 0 obj<</Type/Catalog/Pages 2 0 R>>endobj\n2 0 obj<</Type/Pages/Kids[{$kids}]/Count {$pages}>>endobj\n";

        foreach (range(3, $pages + 2) as $number) {
            $body .= "{$number} 0 obj<</Type/Page/Parent 2 0 R/MediaBox[0 0 200 300]>>endobj\n";
        }

        return UploadedFile::fake()->createWithContent('book.pdf', $body.'trailer<</Root 1 0 R/Size '.($pages + 3).">>\n%%EOF");
    }

    public function test_a_pdf_becomes_private_pages_a_few_at_a_time(): void
    {
        if (! PdfFile::isSupported()) {
            $this->markTestSkipped('Needs the Poppler tools.');
        }

        $this->post('/admin/digital-titles', self::FORM + ['pdf' => $this->pdf(5)])->assertSessionHasNoErrors();
        $title = DigitalTitle::sole();
        $this->assertSame([5, 0, false], [$title->pages_total, $title->pages_ready, $title->isPublished()]);

        $this->postJson("/admin/digital-titles/{$title->id}/prepare")->assertExactJson(['ready' => 4, 'total' => 5]);
        $this->postJson("/admin/digital-titles/{$title->id}/prepare")->assertExactJson(['ready' => 5, 'total' => 5]);
        $this->assertTrue($title->refresh()->isPublished());
        Storage::disk('local')->assertExists([$title->pdf_path, $title->coverPath(), $title->pagePath(1), $title->pagePath(5)]);

        [$oldPdf, $oldPage] = [$title->pdf_path, $title->pagePath(1)];
        $this->put("/admin/digital-titles/{$title->id}", self::FORM + ['pdf' => $this->pdf(1)])->assertSessionHasNoErrors();
        Storage::disk('local')->assertMissing([$oldPdf, $oldPage]);
        $this->assertSame([1, 0], [$title->refresh()->pages_total, $title->pages_ready]);
    }

    public function test_a_broken_pdf_is_refused_with_a_clear_message(): void
    {
        if (! PdfFile::isSupported()) {
            $this->markTestSkipped('Needs the Poppler tools.');
        }

        $this->post('/admin/digital-titles', self::FORM + ['pdf' => UploadedFile::fake()->createWithContent('book.pdf', "%PDF-1.4\nbroken")])->assertSessionHasErrors('pdf');
    }

    public function test_confirming_rights_needs_a_note_and_is_logged(): void
    {
        $this->post('/admin/digital-titles', ['rights_note' => ''] + self::FORM)->assertSessionHasErrors('rights_note');
        $this->post('/admin/digital-titles', self::FORM)->assertSessionHasNoErrors();
        $title = DigitalTitle::sole();
        $this->assertSame([250000, false], [$title->price_paise, $title->isPublished()]);
        $this->assertNotNull($title->rights_cleared_at);

        $this->put("/admin/digital-titles/{$title->id}", ['rights_cleared' => 0] + self::FORM)->assertSessionHasNoErrors();
        $this->assertNull($title->refresh()->rights_cleared_at);
        $this->assertDatabaseHas('activities', ['description' => 'Withdrew the digital rights of Bridal Book']);
    }

    public function test_an_ordered_title_or_plan_is_kept(): void
    {
        $title = DigitalTitle::factory()->create();
        Order::factory()->create(['item_id' => $title->id]);
        $this->delete("/admin/digital-titles/{$title->id}")->assertForbidden();

        $plan = AccessPlan::factory()->create();
        Order::factory()->create(['item_type' => 'access_plan', 'item_id' => $plan->id]);
        $this->actingAs(User::factory()->staff(Permission::Sales)->create())->delete("/admin/plans/{$plan->id}")->assertSessionHas('error');

        $this->assertModelExists($title);
        $this->assertModelExists($plan);
    }

    public function test_a_collection_plan_needs_a_collection(): void
    {
        $this->actingAs(User::factory()->staff(Permission::Sales)->create());
        $form = ['name' => 'Bridal pass', 'scope' => 'collection', 'price' => 5000, 'months' => 3];
        $boxes = Category::create(['type' => CategoryType::Box, 'name' => 'Ring boxes']);
        $bridal = Category::create(['type' => CategoryType::Title, 'name' => 'Bridal']);

        $this->post('/admin/plans', $form)->assertSessionHasErrors('category_id');
        $this->post('/admin/plans', $form + ['category_id' => $boxes->id])->assertSessionHasErrors('category_id');
        $this->post('/admin/plans', $form + ['category_id' => $bridal->id])->assertSessionHasNoErrors();
        $this->assertSame([$bridal->id, 500000], [AccessPlan::sole()->category_id, AccessPlan::sole()->price_paise]);
    }

    public function test_catalogue_staff_manage_digital_collections_only(): void
    {
        $this->get('/admin/categories?type=title')->assertOk();
        $this->post('/admin/categories', ['type' => 'title', 'name' => 'Temple'])->assertSessionHasNoErrors();
        $this->post('/admin/categories', ['type' => 'box', 'name' => 'Ring boxes']);

        $this->assertSame(['Temple'], Category::pluck('name')->all());
    }

    /** @return array<string, array{?string, array<int, int>}> */
    public static function pageLists(): array
    {
        return [
            'nothing' => [null, []],
            'ranges and single pages' => ['4, 1-3', [1, 2, 3, 4]],
            'doubles and pages that do not exist' => ['2-3,3,8-12', [2, 3, 8, 9]],
            'wrong way round' => ['5-2', []],
        ];
    }

    #[DataProvider('pageLists')]
    public function test_page_lists_are_read_as_people_write_them(?string $text, array $pages): void
    {
        $this->assertSame($pages, PageList::parse($text, 9));
    }
}
