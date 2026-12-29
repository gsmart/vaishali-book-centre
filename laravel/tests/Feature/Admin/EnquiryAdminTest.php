<?php

namespace Tests\Feature\Admin;

use App\Enums\EnquiryStatus;
use App\Models\Enquiry;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EnquiryAdminTest extends TestCase
{
    use RefreshDatabase;

    public function test_box_manager_can_list_view_and_update_enquiries(): void
    {
        $manager = User::factory()->boxManager()->create();
        $enquiry = Enquiry::factory()->create(['name' => 'Ravi Jewellers']);

        $this->actingAs($manager)->get('/admin/enquiries')->assertOk()->assertSee('Ravi Jewellers');
        $this->actingAs($manager)->get("/admin/enquiries/{$enquiry->id}")->assertOk()->assertSee($enquiry->phone);

        $this->actingAs($manager)->patch("/admin/enquiries/{$enquiry->id}", ['status' => 'contacted'])->assertRedirect();
        $this->assertSame(EnquiryStatus::Contacted, $enquiry->fresh()->status);
    }

    public function test_only_the_owner_can_delete_an_enquiry(): void
    {
        $enquiry = Enquiry::factory()->create();

        $this->actingAs(User::factory()->boxManager()->create())
            ->delete("/admin/enquiries/{$enquiry->id}")->assertForbidden();
        $this->assertModelExists($enquiry);

        $this->actingAs(User::factory()->admin()->create())
            ->delete("/admin/enquiries/{$enquiry->id}")->assertRedirect('/admin/enquiries');
        $this->assertModelMissing($enquiry);
    }

    public function test_designer_and_jeweller_cannot_see_enquiries(): void
    {
        $enquiry = Enquiry::factory()->create();

        foreach ([User::factory()->designer()->create(), User::factory()->jeweller()->create()] as $user) {
            $this->actingAs($user)->get("/admin/enquiries/{$enquiry->id}")->assertForbidden();
            $this->actingAs($user)->patch("/admin/enquiries/{$enquiry->id}", ['status' => 'closed'])->assertForbidden();
        }

        $this->assertSame(EnquiryStatus::New, $enquiry->fresh()->status);
    }

    public function test_status_must_be_valid(): void
    {
        $enquiry = Enquiry::factory()->create();

        $this->actingAs(User::factory()->admin()->create())
            ->patch("/admin/enquiries/{$enquiry->id}", ['status' => 'paid'])
            ->assertSessionHasErrors('status');
    }
}
