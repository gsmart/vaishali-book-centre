<?php

namespace Tests\Feature\Admin;

use App\Models\Box;
use App\Models\Category;
use App\Models\Enquiry;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class BoxCrudTest extends TestCase
{
    use RefreshDatabase;

    private function payload(array $overrides = []): array
    {
        return array_merge([
            'category_id' => Category::factory()->box()->create()->id,
            'name' => 'Velvet ring box',
            'material' => 'Velvet',
            'sizes' => 'Small, Large',
            'colours' => 'Maroon, Navy',
            'description' => 'Soft velvet with satin lining',
            'is_active' => '1',
        ], $overrides);
    }

    public function test_box_manager_can_create_update_and_delete_a_box(): void
    {
        Storage::fake('public');
        $manager = User::factory()->boxManager()->create();

        $this->actingAs($manager)->post('/admin/boxes', $this->payload([
            'image' => UploadedFile::fake()->image('box.jpg'),
        ]))->assertRedirect('/admin/boxes');

        $box = Box::firstWhere('name', 'Velvet ring box');
        $this->assertSame(sprintf('VBC-B-%04d', $box->id), $box->code);
        $this->assertSame('velvet-ring-box-'.strtolower($box->code), $box->slug);
        $this->assertTrue($box->is_active);
        $this->assertSame(['Small', 'Large'], $box->sizeList());
        Storage::disk('public')->assertExists($box->image);

        $oldImage = $box->image;
        $this->actingAs($manager)->put("/admin/boxes/{$box->id}", $this->payload([
            'category_id' => $box->category_id,
            'name' => 'Velvet ring box deluxe',
            'is_active' => '0',
            'image' => UploadedFile::fake()->image('new.jpg'),
        ]))->assertRedirect('/admin/boxes');

        $box->refresh();
        $this->assertSame('Velvet ring box deluxe', $box->name);
        $this->assertFalse($box->is_active);
        Storage::disk('public')->assertMissing($oldImage);
        Storage::disk('public')->assertExists($box->image);

        $this->actingAs($manager)->delete("/admin/boxes/{$box->id}")->assertRedirect('/admin/boxes');
        $this->assertModelMissing($box);
        Storage::disk('public')->assertMissing($box->image);
    }

    public function test_owner_can_manage_boxes_too(): void
    {
        $this->actingAs(User::factory()->admin()->create())
            ->post('/admin/boxes', $this->payload())
            ->assertRedirect('/admin/boxes');

        $this->assertDatabaseHas('boxes', ['name' => 'Velvet ring box']);
    }

    public function test_designer_and_jeweller_cannot_touch_boxes(): void
    {
        $box = Box::factory()->create();

        foreach ([User::factory()->designer()->create(), User::factory()->jeweller()->create()] as $user) {
            $this->actingAs($user)->post('/admin/boxes', $this->payload())->assertForbidden();
            $this->actingAs($user)->put("/admin/boxes/{$box->id}", $this->payload(['name' => 'Hacked']))->assertForbidden();
            $this->actingAs($user)->delete("/admin/boxes/{$box->id}")->assertForbidden();
        }

        $this->assertModelExists($box);
        $this->assertNotSame('Hacked', $box->fresh()->name);
    }

    public function test_box_must_use_a_box_category(): void
    {
        $designCategory = Category::factory()->design()->create();

        $this->actingAs(User::factory()->boxManager()->create())
            ->post('/admin/boxes', $this->payload(['category_id' => $designCategory->id]))
            ->assertSessionHasErrors('category_id');
    }

    public function test_deleting_a_box_keeps_its_enquiries(): void
    {
        $box = Box::factory()->create(['code' => 'VBC-B-0042']);
        $enquiry = Enquiry::factory()->create(['box_id' => $box->id, 'box_code' => $box->code]);

        $this->actingAs(User::factory()->boxManager()->create())->delete("/admin/boxes/{$box->id}");

        $enquiry->refresh();
        $this->assertNull($enquiry->box_id);
        $this->assertSame('VBC-B-0042', $enquiry->box_code);
    }
}
