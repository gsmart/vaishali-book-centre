<?php

namespace Tests\Feature\Admin;

use App\Enums\CategoryType;
use App\Models\Box;
use App\Models\Category;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CategoryCrudTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_can_create_update_and_delete_a_design_category(): void
    {
        $owner = User::factory()->admin()->create();

        $this->actingAs($owner)->post('/admin/categories', [
            'type' => 'design', 'name' => 'Bangles', 'sort_order' => 3, 'is_active' => '1',
        ])->assertRedirect('/admin/categories?type=design');

        $category = Category::firstWhere('name', 'Bangles');
        $this->assertSame(CategoryType::Design, $category->type);
        $this->assertSame('bangles', $category->slug);

        $this->actingAs($owner)->put("/admin/categories/{$category->id}", [
            'name' => 'Gold bangles', 'is_active' => '0',
        ])->assertRedirect();

        $category->refresh();
        $this->assertSame('Gold bangles', $category->name);
        $this->assertFalse($category->is_active);

        $this->actingAs($owner)->delete("/admin/categories/{$category->id}")->assertRedirect();
        $this->assertModelMissing($category);
    }

    public function test_box_manager_can_manage_box_categories_only(): void
    {
        $manager = User::factory()->boxManager()->create();

        $this->actingAs($manager)->post('/admin/categories', ['type' => 'box', 'name' => 'Velvet boxes'])
            ->assertRedirect();
        $this->assertDatabaseHas('categories', ['name' => 'Velvet boxes', 'type' => 'box']);

        $this->actingAs($manager)->post('/admin/categories', ['type' => 'design', 'name' => 'Sneaky'])
            ->assertForbidden();
        $this->assertDatabaseMissing('categories', ['name' => 'Sneaky']);

        $designCategory = Category::factory()->design()->create();
        $this->actingAs($manager)->get("/admin/categories/{$designCategory->id}/edit")->assertForbidden();
        $this->actingAs($manager)->put("/admin/categories/{$designCategory->id}", ['name' => 'Changed'])->assertForbidden();
        $this->actingAs($manager)->delete("/admin/categories/{$designCategory->id}")->assertForbidden();
        $this->assertModelExists($designCategory);
    }

    public function test_box_manager_does_not_see_design_categories_in_the_list(): void
    {
        Category::factory()->design()->create(['name' => 'Secret design cat']);
        Category::factory()->box()->create(['name' => 'Ring boxes']);

        $this->actingAs(User::factory()->boxManager()->create())
            ->get('/admin/categories?type=design')
            ->assertOk()
            ->assertSee('Ring boxes')
            ->assertDontSee('Secret design cat');
    }

    public function test_slug_must_be_unique_within_a_catalogue_but_may_repeat_across_catalogues(): void
    {
        $owner = User::factory()->admin()->create();
        Category::factory()->design()->create(['name' => 'Rings', 'slug' => 'rings']);

        $this->actingAs($owner)->post('/admin/categories', ['type' => 'design', 'name' => 'Rings', 'slug' => 'rings'])
            ->assertSessionHasErrors('slug');

        $this->actingAs($owner)->post('/admin/categories', ['type' => 'box', 'name' => 'Rings', 'slug' => 'rings'])
            ->assertSessionHasNoErrors();
    }

    public function test_parent_must_be_in_the_same_catalogue(): void
    {
        $owner = User::factory()->admin()->create();
        $designParent = Category::factory()->design()->create();

        $this->actingAs($owner)->post('/admin/categories', [
            'type' => 'box', 'name' => 'Child', 'parent_id' => $designParent->id,
        ])->assertSessionHasErrors('parent_id');
    }

    public function test_a_category_with_items_cannot_be_deleted(): void
    {
        $box = Box::factory()->create();

        $this->actingAs(User::factory()->admin()->create())
            ->delete("/admin/categories/{$box->category_id}")
            ->assertSessionHas('error');

        $this->assertModelExists($box->category);
    }
}
