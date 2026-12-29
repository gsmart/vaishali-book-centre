<?php

namespace Tests\Feature\Admin;

use App\Models\Box;
use App\Models\Catalogue;
use App\Models\Design;
use App\Models\TrendingProduct;
use App\Models\User;
use App\Services\TrendingProducts;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TrendingTest extends TestCase
{
    use RefreshDatabase;

    private function actAsOwner(): static
    {
        return $this->actingAs(User::factory()->admin()->create());
    }

    private function pick(Box|Catalogue|Design ...$products): void
    {
        foreach ($products as $product) {
            app(TrendingProducts::class)->add($product);
        }
    }

    /** @return array<int, string> */
    private function onHome(): array
    {
        return $this->get('/')->assertOk()->viewData('trending')->map->displayName()->all();
    }

    public function test_owner_picks_products_of_every_type_and_the_home_page_shows_exactly_those(): void
    {
        $products = [
            'design' => Design::factory()->approved()->create(['title' => 'Lotus choker']),
            'box' => Box::factory()->create(['name' => 'Velvet box']),
            'catalogue' => Catalogue::factory()->create(['title' => 'Gardenia']),
        ];

        $this->actAsOwner();
        foreach ($products as $type => $product) {
            $this->post('/admin/trending', ['type' => $type, 'id' => $product->id])->assertSessionHasNoErrors()->assertRedirect();
        }

        $this->assertSame(['Lotus choker', 'Velvet box', 'Gardenia'], $this->onHome());
        $this->get('/admin/trending')->assertOk()->assertSee('3 of 8 chosen')->assertDontSee('picks for you');
    }

    public function test_without_picks_the_home_page_chooses_by_itself(): void
    {
        $this->assertCount(4, $this->onHome());
        $this->actAsOwner()->get('/admin/trending')->assertSee('picks for you')->assertSee('0 of 8 chosen');
    }

    public function test_owner_changes_the_order_and_removes_a_pick(): void
    {
        [$a, $b, $c] = Catalogue::factory()->count(3)->sequence(['title' => 'A'], ['title' => 'B'], ['title' => 'C'])->create();
        $this->pick($a, $b, $c);
        $this->actAsOwner();

        $this->put("/admin/trending/{$c->trending->id}", ['move' => 'up'])->assertRedirect();
        $this->assertSame(['A', 'C', 'B'], $this->onHome());
        $this->put("/admin/trending/{$a->trending->id}", ['move' => 'up']); // already first
        $this->put("/admin/trending/{$a->trending->id}", ['move' => 'down']);
        $this->assertSame(['C', 'A', 'B'], $this->onHome());
        $this->put("/admin/trending/{$a->trending->id}", ['move' => 'sideways'])->assertSessionHasErrors('move');

        $this->delete("/admin/trending/{$a->trending->id}")->assertRedirect();
        $this->assertSame(['C', 'B'], $this->onHome());
        $this->assertModelExists($a);
    }

    public function test_hidden_picks_leave_the_site_and_deleted_ones_leave_the_list(): void
    {
        [$a, $b] = Catalogue::factory()->count(2)->sequence(['title' => 'A'], ['title' => 'B'])->create();
        $this->pick($a, $b);

        $a->update(['is_active' => false]);
        $this->assertSame(['B'], $this->onHome());
        $this->actAsOwner()->get('/admin/trending')->assertOk()->assertSee('Hidden: not shown on the site');

        $a->delete();
        $this->assertSame(1, TrendingProduct::count());
        $this->get('/admin/trending')->assertOk()->assertDontSee('Hidden: not shown on the site');
    }

    public function test_only_visible_products_can_be_picked_once_and_up_to_the_limit(): void
    {
        $this->actAsOwner();

        $draft = Design::factory()->create();
        $this->post('/admin/trending', ['type' => 'design', 'id' => $draft->id])->assertNotFound();
        $this->post('/admin/trending', ['type' => 'user', 'id' => 1])->assertSessionHasErrors('type');

        $catalogues = Catalogue::factory()->count(TrendingProducts::MAX + 1)->create();
        $this->pick($catalogues[0], $catalogues[0]);
        $this->assertSame(1, TrendingProduct::count());

        $this->pick(...$catalogues->take(TrendingProducts::MAX));
        $this->post('/admin/trending', ['type' => 'catalogue', 'id' => $catalogues->last()->id])->assertSessionHasErrors('id');
        $this->assertSame(TrendingProducts::MAX, TrendingProduct::count());
    }

    public function test_the_product_list_searches_and_leaves_out_what_is_already_picked(): void
    {
        $picked = Catalogue::factory()->create(['title' => 'Gardenia one']);
        Catalogue::factory()->create(['title' => 'Gardenia two', 'code' => 'GAR-2']);
        $this->pick($picked);

        $titles = fn (string $query) => $this->actAsOwner()->get("/admin/trending?{$query}")->assertOk()->viewData('products')->getCollection()->map->displayName()->all();

        $this->assertSame(['Gardenia two'], $titles('type=catalogue&q=gardenia'));
        $this->assertSame(['Gardenia two'], $titles('q=GAR-2'));
        $this->assertSame([], $titles('type=box'));
        $this->assertCount(10, $titles('type=nonsense'));
    }

    public function test_only_the_owner_can_change_trending_products(): void
    {
        $catalogue = Catalogue::factory()->create();
        $this->pick($catalogue);

        foreach (['designer', 'boxManager', 'jeweller'] as $role) {
            $this->actingAs(User::factory()->{$role}()->create());
            $this->post('/admin/trending', ['type' => 'catalogue', 'id' => 1])->assertForbidden();
            $this->put("/admin/trending/{$catalogue->trending->id}", ['move' => 'up'])->assertForbidden();
            $this->delete("/admin/trending/{$catalogue->trending->id}")->assertForbidden();
        }
        $this->assertSame(1, TrendingProduct::count());
    }
}
