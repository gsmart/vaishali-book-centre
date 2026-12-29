<?php

namespace Tests\Feature\Admin;

use App\Enums\DesignStatus;
use App\Models\Category;
use App\Models\Design;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DesignCrudTest extends TestCase
{
    use RefreshDatabase;

    private function payload(array $overrides = []): array
    {
        return array_merge([
            'category_id' => Category::factory()->design()->create()->id,
            'title' => 'Temple necklace',
            'description' => 'Antique finish',
            'specifications' => "Metal: 22K gold\nWeight: 40 g",
            'price' => '2000.50',
        ], $overrides);
    }

    public function test_owner_can_create_view_update_and_delete_a_design(): void
    {
        Storage::fake('public');
        $owner = User::factory()->admin()->create();

        $this->actingAs($owner)->post('/admin/designs', $this->payload([
            'preview_image' => UploadedFile::fake()->image('preview.jpg'),
            'is_featured' => '1',
        ]))->assertRedirect();

        $design = Design::firstWhere('title', 'Temple necklace');
        $this->assertSame($owner->id, $design->designer_id);
        $this->assertSame(200050, $design->price_paise);
        $this->assertSame(DesignStatus::Approved, $design->status); // owner designs default to approved
        $this->assertSame(sprintf('VBC-D-%04d', $design->id), $design->code);
        $this->assertTrue($design->is_featured);
        Storage::disk('public')->assertExists($design->preview_image);

        $this->actingAs($owner)->get("/admin/designs/{$design->id}")->assertOk()->assertSee('Temple necklace');

        $this->actingAs($owner)->put("/admin/designs/{$design->id}", $this->payload([
            'category_id' => $design->category_id, 'title' => 'Temple necklace v2', 'price' => '1500', 'status' => 'draft',
        ]))->assertRedirect();

        $design->refresh();
        $this->assertSame('Temple necklace v2', $design->title);
        $this->assertSame(150000, $design->price_paise);
        $this->assertSame(DesignStatus::Draft, $design->status);

        $image = $design->preview_image;
        $this->actingAs($owner)->delete("/admin/designs/{$design->id}")->assertRedirect('/admin/designs');
        $this->assertModelMissing($design);
        Storage::disk('public')->assertMissing($image);
    }

    public function test_designer_creates_a_draft_owned_by_themselves_whatever_the_form_says(): void
    {
        $designer = User::factory()->designer()->create();
        $someoneElse = User::factory()->designer()->create();

        $this->actingAs($designer)->post('/admin/designs', $this->payload([
            'designer_id' => $someoneElse->id,
            'is_featured' => '1',
        ]))->assertRedirect();

        $design = Design::firstWhere('title', 'Temple necklace');
        $this->assertSame($designer->id, $design->designer_id);
        $this->assertSame(DesignStatus::Draft, $design->status);
        $this->assertFalse($design->is_featured);
    }

    public function test_designer_cannot_set_a_status_directly(): void
    {
        $designer = User::factory()->designer()->create();

        $this->actingAs($designer)->post('/admin/designs', $this->payload(['status' => 'approved']))
            ->assertSessionHasErrors('status');

        $this->assertDatabaseCount('designs', 0);
    }

    public function test_designer_only_sees_and_touches_their_own_designs(): void
    {
        $designer = User::factory()->designer()->create();
        $mine = Design::factory()->create(['designer_id' => $designer->id, 'title' => 'Mine']);
        $theirs = Design::factory()->create(['title' => 'Not mine']);

        $this->actingAs($designer)->get('/admin/designs')
            ->assertOk()->assertSee('Mine')->assertDontSee('Not mine');

        $this->actingAs($designer)->get("/admin/designs/{$mine->id}")->assertOk();
        $this->actingAs($designer)->get("/admin/designs/{$theirs->id}")->assertForbidden();
        $this->actingAs($designer)->get("/admin/designs/{$theirs->id}/edit")->assertForbidden();
        $this->actingAs($designer)->put("/admin/designs/{$theirs->id}", $this->payload())->assertForbidden();
        $this->actingAs($designer)->delete("/admin/designs/{$theirs->id}")->assertForbidden();
        $this->assertModelExists($theirs);
        $this->assertSame('Not mine', $theirs->fresh()->title);
    }

    public function test_designer_cannot_edit_a_design_once_submitted_or_approved(): void
    {
        $designer = User::factory()->designer()->create();

        foreach ([DesignStatus::Submitted, DesignStatus::Approved] as $status) {
            $design = Design::factory()->status($status)->create(['designer_id' => $designer->id]);

            $this->actingAs($designer)->get("/admin/designs/{$design->id}/edit")->assertForbidden();
            $this->actingAs($designer)->put("/admin/designs/{$design->id}", $this->payload())->assertForbidden();
            $this->actingAs($designer)->delete("/admin/designs/{$design->id}")->assertForbidden();
        }
    }

    public function test_designer_can_edit_a_rejected_design_and_it_stays_rejected_until_resubmitted(): void
    {
        $designer = User::factory()->designer()->create();
        $design = Design::factory()->status(DesignStatus::Rejected)->create(['designer_id' => $designer->id]);

        $this->actingAs($designer)->put("/admin/designs/{$design->id}", $this->payload(['title' => 'Fixed']))
            ->assertRedirect();

        $this->assertSame('Fixed', $design->fresh()->title);
        $this->assertSame(DesignStatus::Rejected, $design->fresh()->status);
    }

    public function test_validation_rejects_bad_input(): void
    {
        $owner = User::factory()->admin()->create();
        $boxCategory = Category::factory()->box()->create();

        $this->actingAs($owner)->post('/admin/designs', [
            'category_id' => $boxCategory->id, // must be a design category
            'title' => '',
            'price' => '-5',
        ])->assertSessionHasErrors(['category_id', 'title', 'price']);
    }

    public function test_design_codes_must_be_unique(): void
    {
        $owner = User::factory()->admin()->create();
        Design::factory()->create(['code' => 'VBC-D-0001']);

        $this->actingAs($owner)->post('/admin/designs', $this->payload(['code' => 'VBC-D-0001']))
            ->assertSessionHasErrors('code');
    }
}
