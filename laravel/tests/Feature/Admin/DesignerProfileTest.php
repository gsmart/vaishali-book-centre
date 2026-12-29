<?php

namespace Tests\Feature\Admin;

use App\Enums\Permission;
use App\Enums\ProfileStatus;
use App\Mail\ProfileReviewed;
use App\Mail\ProfileSubmitted;
use App\Models\Activity;
use App\Models\Design;
use App\Models\DesignerProfile;
use App\Models\User;
use App\Support\Settings;
use Database\Factories\DesignerProfileFactory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class DesignerProfileTest extends TestCase
{
    use RefreshDatabase;

    /** A designer whose profile is complete but not on the site. */
    private function profile(ProfileStatus $status = ProfileStatus::Draft): DesignerProfile
    {
        $profile = User::factory()->designer()->create()->designerProfile()->firstOrFail();
        $profile->fill(DesignerProfileFactory::content())->forceFill(['status' => $status])->save();

        return $profile->fresh();
    }

    private function approved(): DesignerProfile
    {
        return User::factory()->approvedDesigner()->create()->designerProfile()->firstOrFail();
    }

    /** @return array<string, mixed> the form as filled in by a browser */
    private function form(array $changes = []): array
    {
        return $changes + ['specialisation' => 'Rings', 'about' => 'I draw rings.', 'skills' => ['cad'], 'styles' => ['minimal']];
    }

    public function test_designer_fills_in_the_profile_sends_it_and_the_team_approves(): void
    {
        Storage::fake('public');
        Mail::fake();
        app(Settings::class)->set('enquiry_email', 'team@example.com');
        $designer = User::factory()->designer()->create();
        $profile = $designer->designerProfile()->firstOrFail();
        $url = "/admin/designers/{$profile->id}";

        $this->actingAs($designer)->get('/admin/designers')->assertRedirect($url);
        $this->put($url, $this->form(['photos' => [UploadedFile::fake()->image('ring.jpg')], 'price_from' => '5000']))->assertSessionHasNoErrors()->assertRedirect($url);
        $this->post("{$url}/submit")->assertSessionHasErrors('consent');
        $this->post("{$url}/submit", ['consent' => '1'])->assertSessionHasNoErrors();

        $profile->refresh();
        $this->assertSame(ProfileStatus::Waiting, $profile->status);
        $this->assertSame(500000, $profile->price_from_paise);
        $this->assertNotNull($profile->consented_at);
        $this->assertFalse($profile->isPublished());
        Mail::assertSent(ProfileSubmitted::class, 'team@example.com');

        $this->actingAs(User::factory()->staff(Permission::Designs)->create())
            ->post("{$url}/approve", ['version' => $profile->version()])->assertSessionHasNoErrors();

        $this->assertSame(ProfileStatus::Approved, $profile->refresh()->status);
        $this->assertSame('Rings', $profile->published['specialisation']);
        Mail::assertSent(ProfileReviewed::class, $designer->email);
    }

    public function test_unfinished_profile_can_be_saved_but_not_sent(): void
    {
        $designer = User::factory()->designer()->create();
        $url = "/admin/designers/{$designer->designerProfile->id}";

        $this->actingAs($designer)->put($url, ['specialisation' => 'Rings'])->assertSessionHasNoErrors();
        $this->post("{$url}/submit", ['consent' => '1'])
            ->assertSessionHasErrors(['profile' => 'Still missing: about the designer, at least one skill, at least one portfolio photo.']);
        $this->assertSame(ProfileStatus::Draft, $designer->designerProfile->fresh()->status);
    }

    public function test_edits_after_approval_wait_while_the_old_version_and_its_photos_stay_live(): void
    {
        Storage::fake('public');
        $profile = $this->approved();
        Storage::disk('public')->put('designers/old.webp', 'x');
        $profile->forceFill(['portfolio' => ['designers/old.webp']]);
        $profile->forceFill(['published' => $profile->content()])->save();
        $url = "/admin/designers/{$profile->id}";

        $this->actingAs($profile->user)->put($url, $this->form(['remove_photos' => ['designers/old.webp'], 'photos' => [UploadedFile::fake()->image('new.jpg')]]))
            ->assertSessionHasNoErrors();

        $profile->refresh();
        $this->assertSame(ProfileStatus::Draft, $profile->status);
        $this->assertSame('Bridal necklaces', $profile->publicVersion()->specialisation);
        $this->assertSame(['designers/old.webp'], $profile->publicVersion()->portfolio);
        Storage::disk('public')->assertExists('designers/old.webp');

        $this->post("{$url}/submit", ['consent' => '1']);
        $this->actingAs(User::factory()->admin()->create())->post("{$url}/approve", ['version' => $profile->version()])->assertSessionHasNoErrors();

        $this->assertSame('Rings', $profile->refresh()->publicVersion()->specialisation);
        Storage::disk('public')->assertMissing('designers/old.webp');
        Storage::disk('public')->assertExists($profile->portfolio[0]);
    }

    public function test_saving_without_a_change_keeps_the_profile_approved(): void
    {
        $profile = $this->approved();

        $this->actingAs($profile->user)->put("/admin/designers/{$profile->id}", $this->form([
            'specialisation' => $profile->specialisation, 'about' => $profile->about, 'experience_years' => $profile->experience_years,
            'styles' => ['bridal'],
        ]))->assertSessionHasNoErrors();

        $this->assertSame(ProfileStatus::Approved, $profile->fresh()->status);
    }

    public function test_owner_approves_a_stuck_designer_directly_with_consent_and_a_reason(): void
    {
        $profile = $this->profile();
        $owner = User::factory()->admin()->create();
        $this->actingAs($owner);
        $url = "/admin/designers/{$profile->id}/approve";

        $this->post($url, ['version' => $profile->version()])->assertSessionHasErrors(['consent', 'note']);
        $this->post($url, ['version' => $profile->version(), 'consent' => '1', 'note' => 'Agreed on WhatsApp'])->assertSessionHasNoErrors();

        $profile->refresh();
        $this->assertTrue($profile->isPublished());
        $this->assertSame($owner->id, $profile->consent_recorded_by);
        $log = Activity::latest('id')->firstOrFail();
        $this->assertStringContainsString('without it being sent in', $log->description);
        $this->assertSame('Agreed on WhatsApp', $log->note);
    }

    public function test_approval_is_refused_when_the_profile_changed_after_it_was_opened(): void
    {
        $profile = $this->profile(ProfileStatus::Waiting);
        $seen = $profile->version();
        $profile->update(['about' => 'Something else']);

        $this->actingAs(User::factory()->admin()->create())
            ->post("/admin/designers/{$profile->id}/approve", ['version' => $seen, 'consent' => '1'])
            ->assertSessionHasErrors(['version' => 'This profile was changed after you opened it. Please check it again before approving.']);
        $this->assertFalse($profile->fresh()->isPublished());
    }

    public function test_team_asks_for_changes_and_the_designer_sends_it_again(): void
    {
        $profile = $this->profile(ProfileStatus::Waiting);
        $url = "/admin/designers/{$profile->id}";
        $owner = User::factory()->admin()->create();

        $this->actingAs($owner)->post("{$url}/send-back", ['decision' => 'changes'])->assertSessionHasErrors('review_note');
        $this->post("{$url}/send-back", ['decision' => 'approved', 'review_note' => 'x'])->assertSessionHasErrors('decision');
        $this->post("{$url}/send-back", ['decision' => 'changes', 'review_note' => 'Add clearer photos'])->assertSessionHasNoErrors();

        $this->actingAs($profile->user)->get($url)->assertOk()->assertSee('Add clearer photos');
        $this->post("{$url}/submit", ['consent' => '1'])->assertSessionHasNoErrors();
        $this->assertSame(ProfileStatus::Waiting, $profile->fresh()->status);
    }

    public function test_waiting_profile_is_locked_until_the_designer_takes_it_back(): void
    {
        $profile = $this->profile(ProfileStatus::Waiting);
        $this->actingAs($profile->user);

        $this->put("/admin/designers/{$profile->id}", $this->form())->assertForbidden();
        $this->post("/admin/designers/{$profile->id}/withdraw")->assertRedirect("/admin/designers/{$profile->id}/edit");
        $this->put("/admin/designers/{$profile->id}", $this->form())->assertSessionHasNoErrors();
        $this->assertSame('Rings', $profile->fresh()->specialisation);
    }

    public function test_rejected_designer_cannot_edit_or_send_but_the_team_can_still_help(): void
    {
        $profile = $this->profile(ProfileStatus::Rejected);

        $this->actingAs($profile->user)->put("/admin/designers/{$profile->id}", $this->form())->assertForbidden();
        $this->post("/admin/designers/{$profile->id}/submit", ['consent' => '1'])->assertForbidden();
        $this->actingAs(User::factory()->admin()->create())->put("/admin/designers/{$profile->id}", $this->form())->assertSessionHasNoErrors();
    }

    public function test_taking_a_profile_off_the_site_needs_new_consent_to_return(): void
    {
        $profile = $this->approved();
        $design = Design::factory()->approved()->for($profile->user, 'designer')->create();
        $this->actingAs(User::factory()->admin()->create())->post("/admin/designers/{$profile->id}/unpublish", ['note' => 'Asked us to'])->assertSessionHasNoErrors();

        $this->assertFalse(Design::published()->whereKey($design->id)->exists());
        $this->assertSame(ProfileStatus::Draft, $profile->refresh()->status);
        $this->post("/admin/designers/{$profile->id}/approve", ['version' => $profile->version(), 'note' => 'Back'])->assertSessionHasErrors('consent');
    }

    public function test_designer_only_reaches_their_own_profile_and_cannot_decide(): void
    {
        $profile = $this->profile(ProfileStatus::Waiting);
        $other = $this->profile();
        $this->actingAs($profile->user);

        foreach (["/admin/designers/{$other->id}", "/admin/designers/{$other->id}/edit"] as $url) {
            $this->get($url)->assertForbidden();
        }
        $this->put("/admin/designers/{$other->id}", $this->form())->assertForbidden();
        $this->post("/admin/designers/{$profile->id}/approve", ['version' => $profile->version(), 'consent' => '1'])->assertForbidden();
        $this->post("/admin/designers/{$profile->id}/send-back", ['decision' => 'changes', 'review_note' => 'x'])->assertForbidden();
        $this->post("/admin/designers/{$profile->id}/unpublish")->assertForbidden();
    }

    /** @return array<string, array{0: string}> */
    public static function otherAccounts(): array
    {
        return ['staff without the area' => ['boxManager'], 'jeweller' => ['jeweller']];
    }

    #[DataProvider('otherAccounts')]
    public function test_other_accounts_are_refused(string $state): void
    {
        $this->actingAs(User::factory()->{$state}()->create())->get('/admin/designers')->assertForbidden();
    }

    public function test_designer_cannot_set_protected_fields_or_remove_photos_that_are_not_theirs(): void
    {
        $profile = $this->profile();
        $this->actingAs($profile->user);

        $this->put("/admin/designers/{$profile->id}", $this->form(['remove_photos' => ['designers/someone-else.webp']]))->assertSessionHasErrors('remove_photos.0');
        $this->put("/admin/designers/{$profile->id}", $this->form(['status' => 'approved', 'published' => ['about' => 'x'], 'is_demo' => '1', 'portfolio' => ['../.env']]))->assertSessionHasNoErrors();

        $profile->refresh();
        $this->assertSame(ProfileStatus::Draft, $profile->status);
        $this->assertNull($profile->published);
        $this->assertFalse($profile->is_demo);
        $this->assertSame(['theme/media/product/jewellery01.webp'], $profile->portfolio);
    }

    public function test_designer_may_not_write_contact_details_but_the_team_may(): void
    {
        $profile = $this->profile();
        $form = $this->form(['about' => 'Call me on 98200 12345']);

        $this->actingAs($profile->user)->put("/admin/designers/{$profile->id}", $form)
            ->assertSessionHasErrors(['about' => 'Please leave out phone numbers, emails, web addresses and @names. Customers reach you through VBC.']);
        $this->actingAs(User::factory()->admin()->create())->put("/admin/designers/{$profile->id}", $form)->assertSessionHasNoErrors();
    }

    public function test_photo_limit_counts_the_ones_already_there(): void
    {
        $profile = $this->profile();
        $photos = array_fill(0, DesignerProfile::MAX_PHOTOS, UploadedFile::fake()->image('a.jpg', 20, 20));

        $this->actingAs($profile->user)->put("/admin/designers/{$profile->id}", $this->form(['photos' => $photos]))
            ->assertSessionHasErrors(['photos' => 'A profile can have up to 12 photos.']);
    }

    public function test_designer_sends_designs_only_after_the_profile_is_approved(): void
    {
        $profile = $this->profile();
        $design = Design::factory()->for($profile->user, 'designer')->create();

        $this->actingAs($profile->user)->get("/admin/designs/{$design->id}")->assertOk()->assertSee('You can send designs for review once');
        $this->post("/admin/designs/{$design->id}/submit")->assertForbidden();
    }

    public function test_deleting_the_account_deletes_the_profile_and_its_photos(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('designers/mine.webp', 'x');
        $profile = $this->profile();
        $profile->update(['portfolio' => ['designers/mine.webp']]);

        $this->actingAs($profile->user)->delete('/profile', ['password' => 'password'])->assertRedirect('/');

        $this->assertModelMissing($profile);
        Storage::disk('public')->assertMissing('designers/mine.webp');
    }
}
