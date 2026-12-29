<?php

namespace Tests\Feature\Site;

use App\Enums\DesignStatus;
use App\Mail\EnquiryReceived;
use App\Models\Box;
use App\Models\Category;
use App\Models\Design;
use App\Models\Enquiry;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class PagesTest extends TestCase
{
    use RefreshDatabase;

    /** @return array<string, array{string, string}> */
    public static function pages(): array
    {
        return [
            'home' => ['/', 'Where Jewellery Heritage Meets Digital Possibility.'],
            'about' => ['/about', 'The Journey Behind The Jewel Pitara'],
            'catalogue' => ['/catalogue', 'Explore Our Jewellery Catalogue'],
            'catalogue detail' => ['/catalogue/catalogue-9', 'Catalogue 9'],
            'photography' => ['/photography', 'Our Photography'],
            'designs' => ['/designs', 'coming soon'],
            'boxes' => ['/boxes', 'Packaging That Makes an Impression'],
            'contact' => ['/contact', 'Send Us Your Questions!'],
            'archive' => ['/archive', 'coming soon'],
            'social media' => ['/social-media', 'coming soon'],
            'ai' => ['/ai', 'Choose Your Creative Plan'],
            'videography' => ['/videography', 'coming soon'],
            'subscription' => ['/subscription', 'coming soon'],
            'faq' => ['/faq', 'When do I receive my order?'],
        ];
    }

    #[DataProvider('pages')]
    public function test_page_renders_with_an_empty_database(string $url, string $text): void
    {
        $this->get($url)->assertOk()->assertSee($text)
            ->assertDontSee('.html"', false)->assertDontSee('Mojuri')->assertDontSee('href="#"', false);
    }

    public function test_every_stylesheet_and_script_address_changes_with_its_content(): void
    {
        foreach (['/', '/about', '/photography', '/ai', '/catalogue', '/designs', '/boxes', '/nothing-here'] as $url) {
            preg_match_all('#(?:href|src)="([^"]+\.(?:css|js)[^"]*)"#', $this->get($url)->getContent(), $links);
            $this->assertNotEmpty($links[1]);
            foreach ($links[1] as $link) {
                $path = public_path(ltrim(parse_url($link, PHP_URL_PATH), '/'));
                if (is_file($path)) { // public/theme is not committed, so it may be missing here
                    $this->assertStringEndsWith('?v='.substr(md5_file($path), 0, 8), $link);
                }
            }
        }
    }

    public function test_menu_order(): void
    {
        $this->get('/')->assertSeeInOrder([
            'Home', 'About Us', 'VBC OG', 'Catalogue', 'Archive', 'Jewel Pitara', 'Jewel Designs', 'Services', 'Jewel Pitara',
            'Designs', 'Social Media', 'AI', 'Photography', 'Videography', '</ul>', 'Subscription', 'Contact Us',
        ], false)->assertDontSee('Fine Jewellery</span>', false);
    }

    public function test_unknown_pages_show_the_site_404(): void
    {
        $this->get('/nothing-here')->assertNotFound()->assertSee('Back to the homepage');
        $this->get('/catalogue/unknown')->assertNotFound();
    }

    public function test_static_html_addresses_redirect(): void
    {
        $this->get('/page-about.html')->assertRedirect('/about');
        $this->get('/jewellery-packaging-boxes.html')->assertRedirect('/boxes');
        $this->get('/fine-jewellery.html')->assertRedirect('/designs');
        $this->get('/ai-brand-videos.html')->assertRedirect('/ai');
    }

    public function test_home_shows_public_items_only(): void
    {
        $category = Category::factory()->design()->create(['name' => 'Necklaces']);
        Design::factory()->approved()->create(['title' => 'Lotus choker', 'category_id' => $category->id]);
        Design::factory()->status(DesignStatus::Submitted)->create(['title' => 'Unreviewed ring']);
        Box::factory()->create(['name' => 'Velvet box']);
        Box::factory()->inactive()->create(['name' => 'Retired box']);

        $this->get('/')->assertSee('Lotus choker')->assertSee('Velvet box')
            ->assertDontSee('Unreviewed ring')->assertDontSee('Retired box');
    }

    public function test_home_trending_mixes_product_types_and_stops_at_four(): void
    {
        $category = Category::factory()->design()->create();
        Design::factory()->approved()->count(6)->create(['category_id' => $category->id]);
        Box::factory()->count(6)->create();

        $trending = $this->get('/')->viewData('trending')->pluck('url');
        $this->assertCount(4, $trending);
        foreach (['/designs/', '/boxes/', '/catalogue/'] as $type) {
            $this->assertTrue($trending->contains(fn (string $url) => str_contains($url, $type)), $type);
        }
    }

    public function test_ai_plan_buttons_name_the_plan_in_the_contact_form(): void
    {
        preg_match_all('#href="([^"]+about=[^"]+)"#', $this->get('/ai')->getContent(), $links);
        $this->assertCount(5, $links[1]);
        $this->get(html_entity_decode($links[1][0]))->assertSee('AI Brand Videos, The Spark (₹15,000 / month)');
    }

    public function test_only_approved_designs_in_active_categories_are_public(): void
    {
        $shown = Design::factory()->approved()->create(['title' => 'Lotus choker']);
        $hidden = Design::factory()->approved()->create([
            'title' => 'Hidden bangle',
            'category_id' => Category::factory()->design()->create(['is_active' => false])->id,
        ]);
        $this->get('/designs')->assertSee('Lotus choker')->assertDontSee('Hidden bangle');
        $this->get("/designs/{$shown->slug}")->assertOk()->assertSee($shown->code);
        $this->get("/designs/{$hidden->slug}")->assertNotFound();

        foreach ([DesignStatus::Draft, DesignStatus::Submitted, DesignStatus::Rejected] as $status) {
            $design = Design::factory()->status($status)->create(['title' => 'Private piece']);
            $this->get("/designs/{$design->slug}")->assertNotFound();
        }
        $this->get('/designs')->assertDontSee('Private piece');
    }

    public function test_designs_filter_by_category_and_search(): void
    {
        $rings = Category::factory()->design()->create(['name' => 'Rings', 'slug' => 'rings']);
        Design::factory()->approved()->create(['title' => 'Ruby ring', 'category_id' => $rings->id]);
        Design::factory()->approved()->create(['title' => 'Pearl necklace']);

        $this->get('/designs?category=rings')->assertSee('Ruby ring')->assertDontSee('Pearl necklace');
        $this->get('/designs?q=pearl')->assertSee('Pearl necklace')->assertDontSee('Ruby ring');
    }

    public function test_contact_message_is_stored_emailed_and_visible_to_the_owner(): void
    {
        Mail::fake();
        config(['vbc.enquiry_notify_email' => 'orders@example.com']);

        $this->post('/contact', ['name' => 'Ravi', 'phone' => '9820000000', 'message' => 'Need a catalogue'])
            ->assertRedirect('/contact')->assertSessionHas('enquiry_sent');

        $enquiry = Enquiry::sole();
        $this->assertNull($enquiry->box_id);
        Mail::assertSent(EnquiryReceived::class, fn ($mail) => $mail->hasTo('orders@example.com'));
        $this->assertStringContainsString('New website enquiry', (new EnquiryReceived($enquiry))->render());

        $owner = User::factory()->create(['role' => 'admin']);
        $this->actingAs($owner)->get('/admin/enquiries')->assertSee('Contact form')->assertDontSee('Deleted box');
        $this->actingAs($owner)->get("/admin/enquiries/{$enquiry->id}")->assertSee('Need a catalogue');
    }

    public function test_contact_form_validates_and_blocks_bots(): void
    {
        $this->post('/contact', ['name' => '', 'phone' => 'x'])->assertSessionHasErrors(['name', 'phone', 'message']);
        $this->post('/contact', ['name' => 'Bot', 'phone' => '9820000000', 'message' => 'Hi', 'website' => 'http://spam'])
            ->assertSessionHasErrors('website');
        $this->assertDatabaseCount('enquiries', 0);
    }

    public function test_contact_form_is_prefilled_safely(): void
    {
        $this->get('/contact?about='.urlencode('<script>x</script>'))->assertOk()->assertDontSee('<script>x', false);
        $this->get('/contact?about=Subscription')->assertSee('more about: Subscription');
    }
}
