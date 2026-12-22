<?php

namespace Tests\Feature\Site;

use App\Mail\EnquiryReceived;
use App\Models\Box;
use App\Models\Category;
use App\Models\Enquiry;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class BoxCatalogueTest extends TestCase
{
    use RefreshDatabase;

    public function test_catalogue_lists_only_active_boxes_in_active_categories(): void
    {
        Box::factory()->create(['name' => 'Shown box']);
        Box::factory()->inactive()->create(['name' => 'Hidden box']);
        Box::factory()->create([
            'name' => 'Box in hidden category',
            'category_id' => Category::factory()->box()->create(['is_active' => false])->id,
        ]);

        $this->get('/boxes')
            ->assertOk()
            ->assertSee('Shown box')
            ->assertDontSee('Hidden box')
            ->assertDontSee('Box in hidden category');
    }

    public function test_catalogue_filters_by_category_and_search(): void
    {
        $rings = Category::factory()->box()->create(['name' => 'Ring boxes', 'slug' => 'ring-boxes']);
        Box::factory()->create(['name' => 'Ruby ring box', 'category_id' => $rings->id]);
        Box::factory()->create(['name' => 'Long necklace case']);

        $this->get('/boxes?category=ring-boxes')->assertSee('Ruby ring box')->assertDontSee('Long necklace case');
        $this->get('/boxes?q=necklace')->assertSee('Long necklace case')->assertDontSee('Ruby ring box');
    }

    public function test_detail_page_shows_an_active_box_and_hides_inactive_ones(): void
    {
        $box = Box::factory()->create(['name' => 'Gift box', 'material' => 'Wood']);
        $hidden = Box::factory()->inactive()->create();

        $this->get("/boxes/{$box->slug}")->assertOk()->assertSee('Gift box')->assertSee('Wood')->assertSee('Send an enquiry');
        $this->get("/boxes/{$hidden->slug}")->assertNotFound();
    }

    public function test_visitor_can_send_an_enquiry_and_the_owner_is_emailed(): void
    {
        Mail::fake();
        config(['vbc.enquiry_notify_email' => 'orders@example.com']);
        $box = Box::factory()->create(['code' => 'VBC-B-0007']);

        $this->post("/boxes/{$box->slug}/enquiry", [
            'name' => 'Ravi', 'phone' => '+91 98200 00000', 'email' => 'ravi@example.com',
            'quantity' => 200, 'message' => 'Need maroon',
        ])->assertRedirect("/boxes/{$box->slug}")->assertSessionHas('enquiry_sent');

        $enquiry = Enquiry::sole();
        $this->assertSame($box->id, $enquiry->box_id);
        $this->assertSame('VBC-B-0007', $enquiry->box_code);
        $this->assertSame('new', $enquiry->status->value);

        Mail::assertSent(EnquiryReceived::class, fn ($mail) => $mail->hasTo('orders@example.com') && $mail->enquiry->is($enquiry));
    }

    public function test_enquiry_is_stored_without_email_when_no_recipient_is_set(): void
    {
        Mail::fake();
        config(['vbc.enquiry_notify_email' => null]);
        $box = Box::factory()->create();

        $this->post("/boxes/{$box->slug}/enquiry", ['name' => 'Ravi', 'phone' => '9820000000'])->assertRedirect();

        $this->assertDatabaseCount('enquiries', 1);
        Mail::assertNothingSent();
    }

    public function test_enquiry_validation_and_spam_trap(): void
    {
        $box = Box::factory()->create();

        $this->post("/boxes/{$box->slug}/enquiry", ['name' => '', 'phone' => 'abc'])
            ->assertSessionHasErrors(['name', 'phone']);

        $this->post("/boxes/{$box->slug}/enquiry", ['name' => 'Bot', 'phone' => '9820000000', 'website' => 'http://spam'])
            ->assertSessionHasErrors('website');

        $this->assertDatabaseCount('enquiries', 0);
    }

    public function test_enquiry_for_an_inactive_box_is_refused(): void
    {
        $box = Box::factory()->inactive()->create();

        $this->post("/boxes/{$box->slug}/enquiry", ['name' => 'Ravi', 'phone' => '9820000000'])->assertNotFound();
        $this->assertDatabaseCount('enquiries', 0);
    }
}
