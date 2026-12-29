<?php

namespace Tests\Feature\Admin;

use App\Enums\DesignStatus;
use App\Models\Design;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DesignReviewTest extends TestCase
{
    use RefreshDatabase;

    public function test_designer_submits_and_owner_approves(): void
    {
        $designer = User::factory()->approvedDesigner()->create();
        $owner = User::factory()->admin()->create();
        $design = Design::factory()->create(['designer_id' => $designer->id]);

        $this->actingAs($designer)->post("/admin/designs/{$design->id}/submit")->assertRedirect();
        $this->assertSame(DesignStatus::Submitted, $design->fresh()->status);
        $this->assertNotNull($design->fresh()->submitted_at);

        $this->actingAs($owner)->post("/admin/designs/{$design->id}/approve")->assertRedirect();
        $this->assertSame(DesignStatus::Approved, $design->fresh()->status);
        $this->assertNotNull($design->fresh()->reviewed_at);
    }

    public function test_owner_rejects_with_a_note_and_designer_can_resubmit(): void
    {
        $designer = User::factory()->approvedDesigner()->create();
        $owner = User::factory()->admin()->create();
        $design = Design::factory()->status(DesignStatus::Submitted)->create(['designer_id' => $designer->id]);

        $this->actingAs($owner)->post("/admin/designs/{$design->id}/reject", [])
            ->assertSessionHasErrors('review_note');

        $this->actingAs($owner)->post("/admin/designs/{$design->id}/reject", ['review_note' => 'Add a side view'])
            ->assertRedirect();
        $this->assertSame(DesignStatus::Rejected, $design->fresh()->status);
        $this->assertSame('Add a side view', $design->fresh()->review_note);

        $this->actingAs($designer)->post("/admin/designs/{$design->id}/submit")->assertRedirect();
        $this->assertSame(DesignStatus::Submitted, $design->fresh()->status);
    }

    public function test_designer_cannot_approve_or_reject_even_their_own_design(): void
    {
        $designer = User::factory()->approvedDesigner()->create();
        $design = Design::factory()->status(DesignStatus::Submitted)->create(['designer_id' => $designer->id]);

        $this->actingAs($designer)->post("/admin/designs/{$design->id}/approve")->assertForbidden();
        $this->actingAs($designer)->post("/admin/designs/{$design->id}/reject", ['review_note' => 'x'])->assertForbidden();

        $this->assertSame(DesignStatus::Submitted, $design->fresh()->status);
    }

    public function test_designer_cannot_submit_someone_elses_design_or_resubmit_an_approved_one(): void
    {
        $designer = User::factory()->approvedDesigner()->create();
        $other = Design::factory()->create();
        $approved = Design::factory()->approved()->create(['designer_id' => $designer->id]);

        $this->actingAs($designer)->post("/admin/designs/{$other->id}/submit")->assertForbidden();
        $this->actingAs($designer)->post("/admin/designs/{$approved->id}/submit")->assertForbidden();
        $this->assertSame(DesignStatus::Approved, $approved->fresh()->status);
    }

    public function test_box_manager_and_jeweller_cannot_review(): void
    {
        $design = Design::factory()->status(DesignStatus::Submitted)->create();

        foreach ([User::factory()->boxManager()->create(), User::factory()->jeweller()->create()] as $user) {
            $this->actingAs($user)->post("/admin/designs/{$design->id}/approve")->assertForbidden();
        }

        $this->assertSame(DesignStatus::Submitted, $design->fresh()->status);
    }
}
