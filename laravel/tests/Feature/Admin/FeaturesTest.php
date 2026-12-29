<?php

namespace Tests\Feature\Admin;

use App\Enums\Feature;
use App\Enums\FeatureMode;
use App\Models\Activity;
use App\Models\Catalogue;
use App\Models\User;
use App\Support\Settings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FeaturesTest extends TestCase
{
    use RefreshDatabase;

    private function set(Feature $feature, FeatureMode $mode): void
    {
        app(Settings::class)->set($feature->settingKey(), $mode->value);
    }

    public function test_a_page_can_be_off_coming_soon_in_test_or_live(): void
    {
        $link = 'menu-item-text">AI<';
        $this->get('/ai')->assertOk()->assertDontSee('is coming soon');

        $this->set(Feature::AiVideos, FeatureMode::Off);
        $this->get('/ai')->assertNotFound();
        $this->get('/about')->assertDontSee($link, false);

        $this->set(Feature::AiVideos, FeatureMode::Soon);
        $this->get('/ai')->assertOk()->assertSee('is coming soon');
        $this->get('/about')->assertSee($link, false);

        $this->set(Feature::AiVideos, FeatureMode::Test);
        $this->get('/ai')->assertSee('is coming soon');
        $this->actingAs(User::factory()->jeweller()->create())->get('/ai')->assertSee('is coming soon');
        $this->actingAs(User::factory()->staff()->create())->get('/ai')->assertDontSee('is coming soon');
    }

    public function test_the_owner_saves_the_switches_and_changes_are_logged(): void
    {
        $this->actingAs(User::factory()->admin()->create());
        $this->put('/admin/features', ['features' => ['reviews' => 'off', 'email' => 'live'], 'enquiry_email' => 'orders@example.com'])->assertSessionHasNoErrors();

        $this->assertSame(FeatureMode::Off, Feature::Reviews->mode());
        $this->assertSame('orders@example.com', app(Settings::class)->enquiryEmail());
        $this->assertSame(['Switched Reviews to Off', 'Changed the enquiry email address to orders@example.com'], Activity::pluck('description')->all());

        // Reviews have no "coming soon", and an empty address wins over the server setting.
        $this->put('/admin/features', ['features' => ['reviews' => 'soon']])->assertSessionHasErrors('features.reviews');
        config(['vbc.enquiry_notify_email' => 'server@example.com']);
        $this->put('/admin/features', ['features' => ['reviews' => 'live'], 'enquiry_email' => ''])->assertSessionHasNoErrors();
        $this->assertNull(app(Settings::class)->enquiryEmail());
    }

    public function test_the_server_kill_switch_wins_and_keeps_the_choice(): void
    {
        $this->set(Feature::Reviews, FeatureMode::Live);
        config(['features.off' => ['reviews']]);

        $this->assertFalse(Feature::Reviews->isOpen());
        $this->actingAs(User::factory()->admin()->create())->get('/admin/features')->assertOk()->assertSee('Forced off on the server');

        config(['features.off' => []]);
        $this->assertTrue(Feature::Reviews->isOpen());
    }

    public function test_reviews_off_hides_them_and_refuses_new_ones(): void
    {
        $catalogue = Catalogue::factory()->create();
        $this->set(Feature::Reviews, FeatureMode::Off);

        $this->actingAs(User::factory()->jeweller()->create());
        $this->get($catalogue->url())->assertOk()->assertDontSee('id="reviews"', false);
        $this->post("/reviews/catalogue/{$catalogue->id}", ['rating' => 5, 'comment' => 'Lovely'])->assertNotFound();
        $this->assertDatabaseCount('reviews', 0);
    }

    public function test_registration_can_be_closed_for_designers_or_everyone(): void
    {
        $form = ['name' => 'X', 'email' => 'x@example.com', 'password' => 'password', 'password_confirmation' => 'password'];

        $this->set(Feature::DesignerRegistration, FeatureMode::Off);
        $this->post('/register', $form + ['role' => 'designer'])->assertSessionHasErrors('role');
        $this->get('/register')->assertOk()->assertDontSee('value="designer"', false);

        $this->set(Feature::Registration, FeatureMode::Off);
        $this->get('/register')->assertRedirect('/login');
        $this->post('/register', $form)->assertSessionHasErrors('role');
        foreach (['admin', 'staff', 'designer', 'jeweller'] as $role) {
            $this->post('/register', $form + ['role' => $role])->assertSessionHasErrors('role');
        }
        $this->get('/')->assertOk()->assertDontSee('data-account-panel="register"', false);
        $this->assertDatabaseCount('users', 0);
    }
}
