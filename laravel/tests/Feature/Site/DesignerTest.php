<?php

namespace Tests\Feature\Site;

use App\Enums\Feature;
use App\Enums\FeatureMode;
use App\Models\Category;
use App\Models\Design;
use App\Models\DesignerProfile;
use App\Models\User;
use App\Support\Settings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DesignerTest extends TestCase
{
    use RefreshDatabase;

    private function openGallery(): void
    {
        app(Settings::class)->set(Feature::DesignersGallery->settingKey(), FeatureMode::Live->value);
    }

    /** @param  array<string, mixed>  $published */
    private function designer(array $published = []): DesignerProfile
    {
        $profile = User::factory()->approvedDesigner()->create(['name' => 'Private Person', 'email' => 'private@example.com', 'phone' => '98200 12345'])->designerProfile()->firstOrFail();
        $profile->forceFill(['published' => $published + $profile->published])->save();

        return $profile;
    }

    public function test_gallery_is_off_until_the_owner_opens_it(): void
    {
        $profile = $this->designer();

        $this->get('/designers')->assertNotFound();
        $this->get("/designers/{$profile->slug()}")->assertNotFound();
        $this->get('/')->assertSee('Jewel Designs')->assertDontSee('Design Showcase');

        $this->openGallery();
        $this->get('/designers')->assertOk();
        $this->get('/')->assertDontSee('Jewel Designs')->assertSeeInOrder(['Design Showcase', 'Design Vault']);
        $this->get('/designs')->assertOk()->assertSee('Design Vault');
    }

    public function test_visitors_see_the_id_and_never_the_name_or_contact_details(): void
    {
        $this->openGallery();
        $profile = $this->designer(['display_name' => 'Hidden Name', 'show_name' => false]);
        $design = Design::factory()->approved()->for($profile->user, 'designer')->create();

        foreach (['/designers', $profile->url(), $design->url()] as $url) {
            $this->get($url)->assertOk()->assertSee($profile->code())
                ->assertDontSee('Hidden Name')->assertDontSee('Private Person')->assertDontSee('private@example.com')->assertDontSee('98200 12345');
        }
    }

    public function test_name_is_shown_when_the_designer_agreed(): void
    {
        $this->openGallery();
        $profile = $this->designer(['display_name' => 'Asha <b>Shah</b>', 'show_name' => true]);

        $this->get($profile->url())->assertOk()->assertSee('Asha &lt;b&gt;Shah', false)->assertDontSee('Asha <b>', false);
    }

    public function test_edits_that_are_not_approved_are_not_shown(): void
    {
        $this->openGallery();
        $profile = $this->designer();
        $profile->update(['specialisation' => 'Secret new work']);

        $this->get('/designers')->assertSee('Bridal necklaces')->assertDontSee('Secret new work');
        $this->get($profile->url())->assertSee('Bridal necklaces')->assertDontSee('Secret new work');
    }

    public function test_filters_use_the_approved_choices(): void
    {
        $this->openGallery();
        $rings = Category::factory()->design()->create(['name' => 'Rings']);
        $cad = $this->designer(['skills' => ['cad'], 'styles' => ['minimal'], 'jewellery_types' => [$rings->id]]);
        $sketch = User::factory()->approvedDesigner()->create()->designerProfile()->firstOrFail();
        $sketch->forceFill(['published' => ['skills' => ['sketching'], 'styles' => ['temple']] + $sketch->published])->save();

        foreach (['skill=cad', 'style=minimal', 'type=rings', 'skill=cad&style=minimal'] as $query) {
            $this->get("/designers?{$query}")->assertSee($cad->url())->assertDontSee($sketch->url());
        }
        $this->get('/designers?skill=cad&style=temple')->assertSee('No designer matches this yet.');
        $this->get("/designers?skill=x'--&type[]=1")->assertOk()->assertSee($cad->url())->assertSee($sketch->url());
    }

    public function test_demo_designers_and_their_designs_are_only_shown_to_the_team(): void
    {
        $this->openGallery();
        $profile = $this->designer();
        $profile->forceFill(['is_demo' => true])->save();
        $design = Design::factory()->approved()->for($profile->user, 'designer')->create();

        $this->get('/designers')->assertDontSee($profile->url());
        $this->get($profile->url())->assertNotFound();
        $this->get($design->url())->assertNotFound();

        $this->actingAs(User::factory()->staff()->create());
        $this->get('/designers')->assertSee($profile->url());
        $this->get($profile->url())->assertOk()->assertSee('Demo profile');
        $this->get($design->url())->assertOk();
    }

    public function test_suspended_designer_disappears_with_their_designs(): void
    {
        $this->openGallery();
        $profile = $this->designer();
        $design = Design::factory()->approved()->for($profile->user, 'designer')->create();
        $this->actingAs(User::factory()->admin()->create())->put("/admin/users/{$profile->user_id}/status", ['status' => 'suspended']);

        $this->get($profile->url())->assertNotFound();
        $this->get($design->url())->assertNotFound();
        $this->get('/designs')->assertDontSee($design->title);
    }

    public function test_approved_design_of_a_designer_without_an_approved_profile_is_not_public(): void
    {
        $design = Design::factory()->approved()->for(User::factory()->designer(), 'designer')->create();

        $this->get($design->url())->assertNotFound();
        $this->get('/')->assertDontSee($design->title);
    }

    public function test_other_spellings_of_a_profile_address_are_not_found(): void
    {
        $this->openGallery();
        $profile = $this->designer();

        $this->get("/designers/anything-{$profile->id}")->assertNotFound();
        $this->get('/designers/vbc-designer-99')->assertNotFound();
    }
}
