<?php

namespace Tests\Feature\Site;

use App\Enums\Feature;
use App\Enums\FeatureMode;
use App\Enums\RequestStatus;
use App\Mail\RequestUpdate;
use App\Models\DesignRequest;
use App\Models\User;
use App\Support\Settings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class DesignStudioTest extends TestCase
{
    use RefreshDatabase;

    private function studio(FeatureMode $mode): void
    {
        app(Settings::class)->set(Feature::DesignStudio->settingKey(), $mode->value);
    }

    /** @return array<string, mixed> */
    private function form(array $changes = []): array
    {
        return $changes + ['name' => 'Asha', 'phone' => '98200 12345', 'email' => 'asha@example.com', 'brief' => 'A light necklace', 'budget' => '20000', 'website' => ''];
    }

    public function test_visitor_sends_a_request_and_lands_on_their_private_page(): void
    {
        Mail::fake();
        Storage::fake('local');
        $this->studio(FeatureMode::Live);
        app(Settings::class)->set('enquiry_email', 'team@example.com');
        $designer = User::factory()->approvedDesigner()->create()->designerProfile()->firstOrFail();

        $this->get("/design-studio?designer={$designer->slug()}")->assertOk()->assertSee($designer->code());
        $response = $this->post('/design-studio', $this->form(['designer' => $designer->slug(), 'references' => [UploadedFile::fake()->image('idea.jpg', 2000, 1000)]]))->assertSessionHasNoErrors();

        $request = DesignRequest::sole();
        $response->assertRedirect($request->trackingUrl());
        $this->assertSame([2000000, $designer->id, false, RequestStatus::New], [$request->budget_paise, $request->preferred_designer_id, $request->is_test, $request->status]);
        $this->assertSame([1600, 800], array_slice(getimagesizefromstring(Storage::disk('local')->get($request->files->sole()->path)), 0, 2));
        $this->get($request->trackingUrl())->assertOk()->assertSee('A light necklace')->assertHeader('X-Robots-Tag', 'noindex, nofollow');
        Mail::assertSent(RequestUpdate::class, 'team@example.com');
        Mail::assertSent(RequestUpdate::class, fn (RequestUpdate $mail) => $mail->hasTo('asha@example.com') && $mail->url === $request->trackingUrl());
    }

    /** @return array<string, array{0: array<string, mixed>, 1: string}> */
    public static function wrongInput(): array
    {
        return [
            'no brief' => [['brief' => ''], 'brief'],
            'bad phone' => [['phone' => 'call me'], 'phone'],
            'date in the past' => [['needed_by' => '2020-01-01'], 'needed_by'],
            'bot field' => [['website' => 'spam'], 'website'],
            'unknown style' => [['style' => 'nope'], 'style'],
        ];
    }

    #[DataProvider('wrongInput')]
    public function test_wrong_input_is_refused(array $changes, string $field): void
    {
        $this->studio(FeatureMode::Live);

        $this->post('/design-studio', $this->form($changes))->assertSessionHasErrors($field);
        $this->assertDatabaseCount('design_requests', 0);
    }

    public function test_only_photos_and_pdf_are_accepted_as_references(): void
    {
        $this->studio(FeatureMode::Live);

        $this->post('/design-studio', $this->form(['references' => [UploadedFile::fake()->createWithContent('page.html', '<script>1</script>')]]))->assertSessionHasErrors('references.0');
    }

    public function test_form_follows_the_switch_but_existing_requests_stay_open(): void
    {
        $request = DesignRequest::factory()->create();

        $this->get('/design-studio')->assertNotFound();
        $this->post('/design-studio', $this->form())->assertNotFound();
        $this->get('/')->assertDontSee('Custom Design Studio');
        $this->get($request->trackingUrl())->assertOk();

        $this->studio(FeatureMode::Soon);
        $this->get('/design-studio')->assertOk()->assertDontSee('studio-form');
        $this->get('/')->assertSee('Custom Design Studio');
    }

    public function test_requests_made_in_test_mode_are_marked(): void
    {
        $this->studio(FeatureMode::Test);

        $this->post('/design-studio', $this->form())->assertNotFound();
        $this->actingAs(User::factory()->admin()->create())->post('/design-studio', $this->form());
        $this->assertTrue(DesignRequest::sole()->is_test);
    }

    public function test_customer_finds_their_requests_in_their_account(): void
    {
        $this->studio(FeatureMode::Live);
        $customer = User::factory()->jeweller()->create();
        $this->actingAs($customer)->post('/design-studio', $this->form());
        $other = DesignRequest::factory()->create();

        $this->get('/dashboard')->assertSee($customer->designRequests()->sole()->trackingUrl())->assertDontSee($other->trackingUrl());

        $this->post("{$other->trackingUrl()}/claim")->assertRedirect($other->trackingUrl());
        $this->assertSame($customer->id, $other->fresh()->user_id);
        $this->actingAs(User::factory()->jeweller()->create())->post("{$other->trackingUrl()}/claim")->assertForbidden();
    }

    public function test_page_is_only_found_with_the_whole_secret_link(): void
    {
        $request = DesignRequest::factory()->create();

        $this->get("/requests/{$request->id}")->assertNotFound();
        $this->get('/requests/'.substr($request->token, 0, 40))->assertNotFound();
        $this->assertArrayNotHasKey('token', $request->toArray());
    }

    public function test_customer_text_is_escaped(): void
    {
        $request = DesignRequest::factory()->create(['brief' => '<script>alert(1)</script>']);

        $this->get($request->trackingUrl())->assertSee('&lt;script&gt;alert(1)', false)->assertDontSee('<script>alert(1)', false);
    }
}
