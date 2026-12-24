<?php

namespace Tests\Feature;

use App\Models\Catalogue;
use App\Models\Design;
use App\Models\DesignType;
use App\Models\Review;
use App\Models\User;
use App\Support\ProductRank;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CatalogueTest extends TestCase
{
    use RefreshDatabase;

    private function owner(): User
    {
        return User::factory()->admin()->create();
    }

    public function test_the_migration_keeps_the_original_nine_catalogues_and_adds_design_types(): void
    {
        $this->assertSame(['PS', 'CDR', 'AI', 'EPS', 'Hand sketch'], DesignType::ordered()->pluck('name')->all());
        $this->get('/catalogue')->assertSeeInOrder(['>Catalogue 1<', '>Catalogue 2<', '>Catalogue 9<'], false);
        $this->get('/catalogue/3')->assertRedirect('/catalogue/catalogue-3');
        $this->get('/catalogue/catalogue-3')->assertOk()->assertSee('img_3873-closeup.webp');
    }

    public function test_owner_adds_edits_and_deletes_a_catalogue_with_images_and_formats(): void
    {
        Storage::fake('public');
        $types = DesignType::whereIn('name', ['PS', 'EPS'])->pluck('id')->all();

        $this->actingAs($this->owner())->post('/admin/catalogues', [
            'title' => 'Diamond Gardenia', 'price' => '1500', 'sold_count' => 7, 'is_active' => 1,
            'specifications' => "Pages: 120\nHard cover", 'design_types' => $types,
            'preview_image' => UploadedFile::fake()->image('cover.jpg'),
            'images' => [UploadedFile::fake()->image('a.jpg'), UploadedFile::fake()->image('b.jpg')],
        ])->assertRedirect('/admin/catalogues')->assertSessionHasNoErrors();

        $catalogue = Catalogue::firstWhere('title', 'Diamond Gardenia');
        $this->assertSame(sprintf('VBC-C-%04d', $catalogue->id), $catalogue->code);
        $this->assertSame('diamond-gardenia-'.strtolower($catalogue->code), $catalogue->slug);
        $this->assertCount(2, $catalogue->images);
        $files = [$catalogue->preview_image, ...$catalogue->images->pluck('path')];
        Storage::disk('public')->assertExists($files);

        $this->get($catalogue->url())->assertOk()->assertSee('Available formats')->assertSeeInOrder(['PS', 'EPS'])
            ->assertSee('120')->assertSee('Hard cover')->assertSee('₹1,500.00')->assertDontSee('Hand sketch');
        $this->get('/admin/catalogues')->assertSee('Diamond Gardenia');
        $this->get("/admin/catalogues/{$catalogue->id}/edit")->assertOk()->assertSee('Remove');

        $slug = $catalogue->slug;
        $this->put("/admin/catalogues/{$catalogue->id}", [
            'title' => 'Gardenia II', 'code' => '', 'is_active' => 1, 'design_types' => [$types[0]],
            'remove_images' => [$catalogue->images[0]->id],
        ])->assertSessionHasNoErrors();
        $catalogue = $catalogue->fresh();
        $this->assertSame($slug, $catalogue->slug);
        $this->assertSame([$types[0]], $catalogue->designTypes->modelKeys());
        $this->assertCount(1, $catalogue->images);
        Storage::disk('public')->assertMissing($files[1]);

        $this->delete("/admin/catalogues/{$catalogue->id}")->assertRedirect();
        $this->assertModelMissing($catalogue);
        Storage::disk('public')->assertMissing($files);
        $this->assertDatabaseCount('product_images', 0);
        $this->assertDatabaseCount('design_typeables', 0);
    }

    public function test_images_of_another_product_cannot_be_removed(): void
    {
        Storage::fake('public');
        $mine = Catalogue::factory()->create();
        $other = Catalogue::factory()->create()->images()->create(['path' => 'x.jpg']);

        $this->actingAs($this->owner())->put("/admin/catalogues/{$mine->id}", ['title' => 'Mine', 'remove_images' => [$other->id]]);
        $this->assertModelExists($other);
    }

    public function test_only_the_owner_reaches_catalogues_masters_and_reviews(): void
    {
        foreach (['/admin/catalogues', '/admin/design-types', '/admin/reviews'] as $url) {
            foreach (['designer', 'box_manager', 'jeweller'] as $role) {
                $this->actingAs(User::factory()->create(['role' => $role]))->get($url)->assertForbidden();
            }
            $this->actingAs($this->owner())->get($url)->assertOk();
        }
    }

    public function test_design_types_master(): void
    {
        $this->actingAs($this->owner());
        $this->post('/admin/design-types', ['name' => 'DXF'])->assertSessionHasNoErrors();
        $this->post('/admin/design-types', ['name' => 'DXF'])->assertSessionHasErrors('name');

        $type = DesignType::firstWhere('name', 'DXF');
        $this->put("/admin/design-types/{$type->id}", ['name' => 'DWG', 'sort_order' => 1]);
        $this->assertSame(['DWG', false], [$type->fresh()->name, $type->fresh()->is_active]);

        Catalogue::factory()->create()->designTypes()->attach($type);
        $this->delete("/admin/design-types/{$type->id}")->assertSessionHas('error');
        $type->catalogues()->detach();
        $this->delete("/admin/design-types/{$type->id}");
        $this->assertModelMissing($type);
    }

    public function test_designers_can_set_formats_but_not_the_sold_count(): void
    {
        $design = Design::factory()->create(['designer_id' => $id = User::factory()->designer()->create()->id]);
        $this->actingAs(User::find($id))->put("/admin/designs/{$design->id}", [
            'title' => 'Ring', 'price' => 10, 'category_id' => $design->category_id, 'code' => $design->code,
            'design_types' => [DesignType::first()->id], 'sold_count' => 999,
        ])->assertSessionHasNoErrors();
        $this->assertCount(1, $design->fresh()->designTypes);
        $this->assertSame(0, $design->fresh()->sold_count);
    }

    public function test_ranking_mixes_sales_and_recency(): void
    {
        $now = now();
        $this->assertGreaterThan(ProductRank::score(0, $now), ProductRank::score(10, $now));                      // more sold wins
        $this->assertGreaterThan(ProductRank::score(5, $now->copy()->subDays(20)), ProductRank::score(5, $now)); // newer wins
        $this->assertGreaterThan(ProductRank::score(0, $now), ProductRank::score(50, $now->copy()->subDays(60))); // best seller beats new
        $this->assertGreaterThan(ProductRank::score(3, $now->copy()->subYear()), ProductRank::score(0, $now));    // but not for ever
        $this->assertGreaterThan(ProductRank::score(0, $now, 1, 5), ProductRank::score(0, $now, 5, 5));           // better reviews win
        $this->assertGreaterThan(ProductRank::score(3, $now, 5, 1), ProductRank::score(10, $now));                // one review does not decide

        Catalogue::query()->delete();
        Catalogue::factory()->create(['title' => 'Plain']);
        Catalogue::factory()->create(['title' => 'Best seller', 'sold_count' => 40]);
        Catalogue::factory()->create(['title' => 'Pinned', 'is_featured' => true]);
        $this->assertSame(['Pinned', 'Best seller', 'Plain'], Catalogue::ranked()->pluck('title')->all());
    }

    public function test_lists_load_in_parts_without_gaps_or_repeats(): void
    {
        Catalogue::query()->delete();
        Catalogue::factory()->count(30)->create();
        Catalogue::factory()->create(['title' => 'Secret', 'is_active' => false]);

        $url = '/catalogue';
        $seen = [];
        for ($pages = 0; $url && $pages < 10; $pages++) {
            $html = $this->get($url)->assertOk()->assertDontSee('Secret')->getContent();
            preg_match_all('#vbc-packaging-product-image" href="([^"]+)"#', $html, $links);
            $seen = [...$seen, ...$links[1]];
            $url = preg_match('#href="([^"]+)"[^>]*data-infinite-next#', $html, $next) ? html_entity_decode($next[1]) : null;
        }
        $this->assertSame(3, $pages);
        $this->assertCount(30, $seen);
        $this->assertCount(30, array_unique($seen));
    }

    public function test_catalogue_filters_by_design_type(): void
    {
        $type = DesignType::firstWhere('name', 'CDR');
        Catalogue::factory()->create(['title' => 'Corel book'])->designTypes()->attach($type);
        $this->get("/catalogue?type={$type->id}")->assertSee('Corel book')->assertDontSee('>Catalogue 1<', false);
    }

    public function test_reviews_need_login_and_approval(): void
    {
        $catalogue = Catalogue::factory()->create();
        $url = "/reviews/catalogue/{$catalogue->id}";
        $this->post($url, ['rating' => 5, 'comment' => 'Lovely work'])->assertRedirect('/login');

        $jeweller = User::factory()->create(['name' => 'Ravi']);
        $this->actingAs($jeweller)->post($url, ['rating' => 9, 'comment' => ''])->assertSessionHasErrors(['rating', 'comment']);
        $this->post($url, ['rating' => 5, 'comment' => 'Lovely work', 'approved_at' => now()])->assertRedirect($catalogue->url().'#reviews');
        $this->get($catalogue->url())->assertSee('Reviews (0)');

        $review = Review::sole();
        $before = $catalogue->fresh()->rank_score;
        $this->actingAs($this->owner())->put("/admin/reviews/{$review->id}");
        $this->assertGreaterThan($before, $catalogue->fresh()->rank_score);
        $this->get($catalogue->url())->assertSee('Reviews (1)')->assertSee('Lovely work')->assertSee('Ravi');

        // Changing it replaces the review and sends it back for approval.
        $this->actingAs($jeweller)->post($url, ['rating' => 1, 'comment' => 'Changed my mind']);
        $this->assertDatabaseCount('reviews', 1);
        $this->get($catalogue->url())->assertSee('Reviews (0)');
    }

    public function test_hidden_products_cannot_be_opened_or_reviewed(): void
    {
        $hidden = Catalogue::factory()->create(['is_active' => false]);
        $draft = Design::factory()->create();
        $this->get("/catalogue/{$hidden->slug}")->assertNotFound();
        $this->actingAs(User::factory()->create());
        $this->post("/reviews/catalogue/{$hidden->id}", ['rating' => 5, 'comment' => 'Nice one'])->assertNotFound();
        $this->post("/reviews/design/{$draft->id}", ['rating' => 5, 'comment' => 'Nice one'])->assertNotFound();
        $this->post('/reviews/user/1', ['rating' => 5, 'comment' => 'Nice one'])->assertNotFound();
    }

    public function test_popup_login_and_registration(): void
    {
        $this->get('/')->assertSee('id="account-popup"', false);
        $jeweller = User::factory()->create(['email' => 'j@example.com']);
        $this->postJson('/login', ['email' => 'j@example.com', 'password' => 'wrong'])->assertUnprocessable()->assertJsonValidationErrors('email');
        $this->postJson('/login', ['email' => 'j@example.com', 'password' => 'password'])->assertOk()->assertJson(['redirect' => null]);
        $this->assertAuthenticatedAs($jeweller);
        $this->get('/')->assertSee($jeweller->name)->assertSee('Log out');
        $this->post('/logout');

        $new = ['name' => 'Asha', 'email' => 'asha@example.com', 'password' => 'long-enough-1', 'password_confirmation' => 'long-enough-1'];
        $this->postJson('/register', $new + ['role' => 'admin'])->assertUnprocessable();
        $this->postJson('/register', $new + ['role' => 'designer'])->assertOk()->assertJson(['redirect' => route('dashboard')]);
    }
}
