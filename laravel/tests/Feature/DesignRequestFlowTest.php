<?php

namespace Tests\Feature;

use App\Enums\Permission;
use App\Enums\RequestFileKind;
use App\Enums\RequestStatus;
use App\Mail\RequestUpdate;
use App\Models\Activity;
use App\Models\DesignRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class DesignRequestFlowTest extends TestCase
{
    use RefreshDatabase;

    private const QUOTE = [
        'price' => 10000, 'advance_percent' => 50, 'commission_percent' => 10, 'days' => 10, 'revisions' => 1,
        'licence' => 'exclusive', 'scope' => 'One necklace', 'deliverables' => 'STL and JPG', 'terms' => 'No refund after start.',
    ];

    private function admin(DesignRequest $request, string $path = ''): string
    {
        return "/admin/requests/{$request->id}{$path}";
    }

    /** @return array<string, mixed> */
    private function payment(int $amount, string $direction = 'received'): array
    {
        return ['direction' => $direction, 'amount' => $amount, 'method' => 'upi', 'paid_on' => now(config('vbc.timezone'))->toDateString()];
    }

    public function test_request_goes_from_quote_to_delivery_and_settlement(): void
    {
        Storage::fake('local');
        $team = User::factory()->staff(Permission::Requests)->create();
        $designer = User::factory()->approvedDesigner()->create();
        $request = DesignRequest::factory()->create();
        $page = $request->trackingUrl();

        $this->actingAs($team)->put($this->admin($request, '/assign'), ['designer_id' => $designer->designerProfile->id, 'designer_brief' => 'A necklace'])->assertSessionHasNoErrors();
        $this->put($this->admin($request, '/quote'), self::QUOTE + ['valid_until' => now()->addDays(5)->toDateString()])->assertSessionHasNoErrors();
        $this->assertSame(RequestStatus::Quoted, $request->refresh()->status);

        auth()->logout();
        $this->get($page)->assertSee('₹10,000')->assertSee('No refund after start.');
        $this->post($page, ['action' => 'accept', 'accepted_name' => 'Asha', 'agree' => '1', 'version' => $request->quoteVersion()])->assertSessionHasNoErrors();
        $this->assertSame([RequestStatus::Accepted, 'Asha'], [$request->refresh()->status, $request->accepted_name]);

        $this->actingAs($team)->post($this->admin($request, '/steps/start'))->assertSessionHasErrors(['step' => 'The advance is short by ₹5,000. To start anyway, write a reason.']);
        $this->post($this->admin($request, '/payments'), $this->payment(5000))->assertSessionHasNoErrors();
        $this->post($this->admin($request, '/steps/start'))->assertSessionHasNoErrors();

        $this->actingAs($designer)->post($this->admin($request, '/files'), ['kind' => 'concept', 'files' => [UploadedFile::fake()->image('v1.jpg', 1500, 1500)]])->assertSessionHasNoErrors();
        $concept = $request->files()->sole();
        $this->assertNull($concept->customer_at);

        $this->actingAs($team)->post($this->admin($request, '/share'), ['files' => [$concept->id]])->assertSessionHasNoErrors();
        auth()->logout();
        $this->get("{$page}/files/{$concept->id}")->assertOk()->assertHeader('Content-Type', 'image/webp');
        $this->post($page, ['action' => 'changes', 'body' => 'Lighter please'])->assertSessionHasNoErrors();
        $this->assertSame([RequestStatus::Designing, 1], [$request->refresh()->status, $request->revisions_used]);

        $this->actingAs($team)->post($this->admin($request, '/share'), ['files' => [$concept->id]])->assertSessionHasErrors(['step' => 'Choose at least one design the customer has not seen yet.']);
        $second = $request->files()->create(['kind' => 'concept', 'path' => 'v2.webp', 'name' => 'v2.jpg', 'designer_at' => now()]);
        $this->post($this->admin($request, '/share'), ['files' => [$second->id]])->assertSessionHasNoErrors();
        auth()->logout();
        $this->post($page, ['action' => 'changes', 'body' => 'Again'])->assertSessionHasErrors('step');
        $this->post($page, ['action' => 'approve'])->assertSessionHasNoErrors();

        $this->actingAs($designer)->post($this->admin($request, '/files'), ['kind' => 'final', 'files' => [UploadedFile::fake()->create('necklace.stl', 20)]])->assertSessionHasNoErrors();
        $final = $request->files()->where('kind', RequestFileKind::Final)->sole();
        auth()->logout();
        $this->get("{$page}/files/{$final->id}")->assertNotFound();

        $this->actingAs($team)->post($this->admin($request, '/steps/deliver'))->assertSessionHasErrors(['step' => '₹5,000 is still to be paid. To release the files anyway, write a reason.']);
        $this->post($this->admin($request, '/payments'), $this->payment(5000));
        $this->post($this->admin($request, '/steps/deliver'))->assertSessionHasNoErrors();
        auth()->logout();
        $this->get("{$page}/files/{$final->id}")->assertOk()->assertDownload("Final file {$final->id}.stl");

        $this->actingAs($team)->post($this->admin($request, '/steps/settle'))->assertSessionHasNoErrors();
        $this->assertSame([RequestStatus::Delivered, 900000], [$request->refresh()->status, $request->designerFeePaise()]);
        $this->assertNotNull($request->settled_at);
    }

    public function test_quote_changed_after_the_page_was_opened_cannot_be_accepted(): void
    {
        $request = DesignRequest::factory()->quoted()->create()->fresh();
        $seen = $request->quoteVersion();
        $request->forceFill(['price_paise' => 2000000])->save();

        $this->post($request->trackingUrl(), ['action' => 'accept', 'accepted_name' => 'Asha', 'agree' => '1', 'version' => $seen])->assertSessionHasErrors('version');
        $this->assertSame(RequestStatus::Quoted, $request->fresh()->status);
    }

    public function test_expired_quote_is_refused_for_the_customer_but_the_team_can_still_accept_it(): void
    {
        $request = DesignRequest::factory()->quoted()->create(['valid_until' => now()->subDays(2)->toDateString()])->fresh();

        $this->get($request->trackingUrl())->assertSee('This quote has expired')->assertDontSee('Accept the quote');
        $this->post($request->trackingUrl(), ['action' => 'accept', 'accepted_name' => 'Asha', 'agree' => '1', 'version' => $request->quoteVersion()])->assertSessionHasErrors('step');

        $this->actingAs(User::factory()->admin()->create())->post($this->admin($request, '/steps/accept'))->assertSessionHasErrors('note');
        $this->post($this->admin($request, '/steps/accept'), ['note' => 'By phone'])->assertSessionHasNoErrors();
        $this->assertSame(RequestStatus::Accepted, $request->fresh()->status);
        $this->assertSame('By phone', Activity::latest('id')->firstOrFail()->note);
    }

    public function test_team_can_start_and_release_early_only_with_a_reason_in_the_history(): void
    {
        $this->actingAs(User::factory()->admin()->create());
        $accepted = DesignRequest::factory()->at(RequestStatus::Accepted)->create();
        $approved = DesignRequest::factory()->at(RequestStatus::Approved)->create();

        foreach ([[$accepted, 'start', RequestStatus::Designing], [$approved, 'deliver', RequestStatus::Delivered]] as [$request, $step, $status]) {
            $this->post($this->admin($request, "/steps/{$step}"))->assertSessionHasErrors('step');
            $this->post($this->admin($request, "/steps/{$step}"), ['note' => 'Old customer'])->assertSessionHasNoErrors();
            $this->assertSame($status, $request->fresh()->status);
            $this->assertSame('Old customer', Activity::latest('id')->firstOrFail()->note);
        }
    }

    /** @return array<string, array{0: RequestStatus, 1: string}> */
    public static function stepsOutOfOrder(): array
    {
        return [
            'start before accepted' => [RequestStatus::Quoted, 'start'],
            'approve before shown' => [RequestStatus::Designing, 'approve'],
            'deliver before approved' => [RequestStatus::Review, 'deliver'],
            'accept twice' => [RequestStatus::Accepted, 'accept'],
            'pay designer before delivery' => [RequestStatus::Approved, 'settle'],
            'cancel after delivery' => [RequestStatus::Delivered, 'cancel'],
            'reopen what is open' => [RequestStatus::Designing, 'reopen'],
        ];
    }

    #[DataProvider('stepsOutOfOrder')]
    public function test_steps_out_of_order_are_refused(RequestStatus $status, string $step): void
    {
        $request = DesignRequest::factory()->at($status)->create();

        $this->actingAs(User::factory()->admin()->create())->post($this->admin($request, "/steps/{$step}"), ['note' => 'x'])->assertSessionHasErrors('step');
        $this->assertSame($status, $request->fresh()->status);
    }

    public function test_designer_sees_the_job_but_nothing_about_the_customer_or_price(): void
    {
        $designer = User::factory()->approvedDesigner()->create();
        $request = DesignRequest::factory()->at(RequestStatus::Designing)->assigned($designer)->create([
            'name' => 'Secret Customer', 'phone' => '91234 56789', 'email' => 'secret@example.com', 'brief' => 'My own words', 'budget_paise' => 7777700,
        ]);
        $reference = $request->files()->create(['kind' => 'reference', 'path' => 'x.webp', 'name' => 'secret-customer-shop.jpg']);
        $shared = $request->files()->create(['kind' => 'reference', 'path' => 'y.webp', 'name' => 'secret-customer-ring.jpg', 'designer_at' => now()]);
        $request->messages()->create(['thread' => 'customer', 'from_team' => false, 'body' => 'Customer side']);
        $request->messages()->create(['thread' => 'designer', 'from_team' => true, 'body' => 'Designer side']);

        $page = $this->actingAs($designer)->get($this->admin($request))->assertOk()->assertSee('Make a light necklace')->assertSee('Designer side')->assertSee('₹9,000')->assertSee("Reference {$shared->id}.webp");
        foreach (['Secret Customer', '91234 56789', 'secret@example.com', 'secret-customer', 'My own words', '77,777', '₹10,000', 'Customer side', $request->token] as $private) {
            $page->assertDontSee($private);
        }

        $this->get('/admin/requests')->assertOk()->assertSee($request->code())->assertDontSee('Secret Customer');
        $this->get($this->admin($request, "/files/{$reference->id}"))->assertNotFound();
    }

    public function test_customer_sees_nothing_about_the_designer_or_commission(): void
    {
        $designer = User::factory()->approvedDesigner()->create(['name' => 'Secret Designer', 'email' => 'maker@example.com']);
        $request = DesignRequest::factory()->at(RequestStatus::Designing)->assigned($designer)->create();
        $hidden = $request->files()->create(['kind' => 'concept', 'path' => 'x.webp', 'name' => 'by-secret-designer.jpg', 'designer_at' => now()]);
        $request->messages()->create(['thread' => 'designer', 'from_team' => false, 'body' => 'Designer side']);

        $page = $this->get($request->trackingUrl())->assertOk()->assertSee($designer->designerProfile->code());
        foreach (['Secret Designer', 'maker@example.com', 'by-secret-designer', 'Designer side', '₹9,000', 'commission'] as $private) {
            $page->assertDontSee($private);
        }
        $this->get("{$request->trackingUrl()}/files/{$hidden->id}")->assertNotFound();
    }

    public function test_file_of_another_request_is_not_found_through_your_own_link(): void
    {
        $mine = DesignRequest::factory()->create();
        $file = DesignRequest::factory()->create()->files()->create(['kind' => 'final', 'path' => 'x.zip', 'name' => 'x.zip', 'customer_at' => now(), 'designer_at' => now()]);

        $this->get("{$mine->trackingUrl()}/files/{$file->id}")->assertNotFound();
        $this->actingAs(User::factory()->admin()->create())->get($this->admin($mine, "/files/{$file->id}"))->assertNotFound();
    }

    public function test_designer_cannot_use_the_teams_buttons_or_another_designers_job(): void
    {
        $designer = User::factory()->approvedDesigner()->create();
        $job = DesignRequest::factory()->at(RequestStatus::Approved)->assigned($designer)->create();
        $other = DesignRequest::factory()->at(RequestStatus::Designing)->create();
        $this->actingAs($designer);

        $this->get($this->admin($other))->assertForbidden();
        $this->post($this->admin($other, '/messages'), ['thread' => 'designer', 'body' => 'Hi'])->assertForbidden();
        $this->post($this->admin($job, '/steps/deliver'), ['note' => 'x'])->assertForbidden();
        $this->put($this->admin($job, '/quote'), self::QUOTE)->assertForbidden();
        $this->put($this->admin($job, '/assign'), [])->assertForbidden();
        $this->post($this->admin($job, '/share'), [])->assertForbidden();
        $this->post($this->admin($job, '/payments'), $this->payment(1))->assertForbidden();
        $this->get('/admin/requests/create')->assertForbidden();
        $this->delete($this->admin($job))->assertForbidden();
        $this->post($this->admin($job, '/messages'), ['thread' => 'customer', 'body' => 'Hi'])->assertSessionHasErrors('thread');
        $this->post($this->admin($job, '/messages'), ['thread' => 'designer', 'body' => 'Call 98200 12345'])->assertSessionHasErrors('body');
        $this->post($this->admin($job, '/messages'), ['thread' => 'designer', 'body' => 'Ready soon'])->assertSessionHasNoErrors();
        $this->assertTrue($job->fresh()->isUnseen());
    }

    /** @return array<string, array{0: string}> */
    public static function otherAccounts(): array
    {
        return ['staff without the area' => ['boxManager'], 'jeweller' => ['jeweller']];
    }

    #[DataProvider('otherAccounts')]
    public function test_other_accounts_are_refused(string $state): void
    {
        $request = DesignRequest::factory()->create();
        $this->actingAs(User::factory()->{$state}()->create());

        $this->get('/admin/requests')->assertForbidden();
        $this->get($this->admin($request))->assertForbidden();
        $this->post($this->admin($request, '/steps/cancel'), ['note' => 'x'])->assertForbidden();
    }

    public function test_payments_can_be_returned_and_voided_but_never_below_zero(): void
    {
        $request = DesignRequest::factory()->at(RequestStatus::Designing)->create();
        $this->actingAs(User::factory()->admin()->create());

        $this->post($this->admin($request, '/payments'), $this->payment(5000));
        $this->post($this->admin($request, '/payments'), $this->payment(6000, 'returned'))->assertSessionHasErrors('amount');
        $this->post($this->admin($request, '/payments'), $this->payment(2000, 'returned'))->assertSessionHasNoErrors();
        $this->assertSame(300000, $request->fresh()->paidPaise());

        [$received, $returned] = $request->payments()->get();
        $this->delete($this->admin($request, "/payments/{$received->id}"), ['reason' => 'Typo'])->assertSessionHasErrors('amount');
        $this->delete($this->admin($request, "/payments/{$returned->id}"), ['reason' => 'Typo'])->assertSessionHasNoErrors();
        $this->delete($this->admin($request, "/payments/{$received->id}"), ['reason' => 'Typo'])->assertSessionHasNoErrors();
        $this->assertSame(0, $request->fresh()->paidPaise());
        $this->assertSame(2, $request->payments()->count());
    }

    public function test_payment_of_another_request_cannot_be_voided(): void
    {
        $payment = DesignRequest::factory()->quoted()->create()->payments()->create(['amount_paise' => 100, 'method' => 'cash', 'paid_on' => now()]);

        $this->actingAs(User::factory()->admin()->create())->delete($this->admin(DesignRequest::factory()->create(), "/payments/{$payment->id}"), ['reason' => 'x'])->assertNotFound();
        $this->assertNull($payment->fresh()->voided_at);
    }

    public function test_changed_quote_must_be_accepted_again(): void
    {
        $request = DesignRequest::factory()->at(RequestStatus::Accepted)->create();

        $this->actingAs(User::factory()->admin()->create())->put($this->admin($request, '/quote'), ['price' => 12000, 'valid_until' => now()->addDay()->toDateString()] + self::QUOTE)->assertSessionHasNoErrors();
        $this->assertSame([RequestStatus::Quoted, null, 1200000], [$request->refresh()->status, $request->accepted_at, $request->price_paise]);
    }

    public function test_cancelled_request_opens_again_where_it_was(): void
    {
        $request = DesignRequest::factory()->at(RequestStatus::Review)->create();
        $this->actingAs(User::factory()->admin()->create());

        $this->post($this->admin($request, '/steps/cancel'))->assertSessionHasErrors('note');
        $this->post($this->admin($request, '/steps/cancel'), ['note' => 'Customer changed their mind'])->assertSessionHasNoErrors();
        $this->get($request->trackingUrl())->assertSee('This request is cancelled')->assertDontSee('Approve the design');
        $this->post($this->admin($request, '/steps/reopen'))->assertSessionHasNoErrors();
        $this->assertSame(RequestStatus::Review, $request->fresh()->status);
    }

    public function test_only_suitable_designers_can_be_assigned(): void
    {
        $request = DesignRequest::factory()->create();
        $demo = User::factory()->approvedDesigner()->create()->designerProfile()->firstOrFail();
        $demo->forceFill(['is_demo' => true])->save();
        $suspended = User::factory()->approvedDesigner()->create();
        $suspended->forceFill(['status' => 'suspended'])->save();
        $this->actingAs(User::factory()->admin()->create());

        foreach ([$demo->id, $suspended->designerProfile->id, 999] as $id) {
            $this->put($this->admin($request, '/assign'), ['designer_id' => $id, 'designer_brief' => 'x'])->assertSessionHasErrors('designer_id');
        }
        $this->assertNull($request->fresh()->designer_id);
    }

    public function test_designer_is_told_once_when_a_job_is_given_to_them(): void
    {
        Mail::fake();
        $designer = User::factory()->approvedDesigner()->create();
        $request = DesignRequest::factory()->create();
        $this->actingAs(User::factory()->admin()->create());

        $this->put($this->admin($request, '/assign'), ['designer_id' => $designer->designerProfile->id, 'designer_brief' => 'One']);
        $this->put($this->admin($request, '/assign'), ['designer_id' => $designer->designerProfile->id, 'designer_brief' => 'Two']);

        Mail::assertSent(RequestUpdate::class, 1);
        Mail::assertSent(RequestUpdate::class, $designer->email);
    }

    /** @return array<string, array{0: string, 1: string}> */
    public static function badFiles(): array
    {
        return ['program as final' => ['final', 'virus.exe'], 'web page as final' => ['final', 'page.html'], 'CAD as concept' => ['concept', 'ring.stl']];
    }

    #[DataProvider('badFiles')]
    public function test_unsuitable_files_are_refused(string $kind, string $name): void
    {
        $designer = User::factory()->approvedDesigner()->create();
        $request = DesignRequest::factory()->at(RequestStatus::Designing)->assigned($designer)->create();

        $this->actingAs($designer)->post($this->admin($request, '/files'), ['kind' => $kind, 'files' => [UploadedFile::fake()->create($name, 5)]])->assertSessionHasErrors('files.0');
        $this->assertSame(0, $request->files()->count());
    }

    public function test_link_replaces_a_file_that_is_too_large_and_stays_hidden_until_release(): void
    {
        $request = DesignRequest::factory()->at(RequestStatus::Approved)->create();
        $this->actingAs(User::factory()->admin()->create());

        $this->post($this->admin($request, '/files'), ['kind' => 'final', 'url' => 'javascript:alert(1)'])->assertSessionHasErrors('url');
        $this->post($this->admin($request, '/files'), ['kind' => 'final', 'url' => 'https://drive.example.com/abc'])->assertSessionHasNoErrors();
        $file = $request->files()->sole();
        $this->get("{$request->trackingUrl()}/files/{$file->id}")->assertNotFound();
        $this->post($this->admin($request, '/steps/deliver'), ['note' => 'Paid in cash']);
        $this->get("{$request->trackingUrl()}/files/{$file->id}")->assertRedirect('https://drive.example.com/abc');
    }

    public function test_file_the_customer_has_seen_cannot_be_removed(): void
    {
        Storage::fake('local');
        Storage::disk('local')->put('a.webp', 'x');
        $request = DesignRequest::factory()->at(RequestStatus::Review)->create();
        $new = $request->files()->create(['kind' => 'concept', 'path' => 'a.webp', 'name' => 'a.jpg']);
        $seen = $request->files()->create(['kind' => 'concept', 'path' => 'b.webp', 'name' => 'b.jpg', 'customer_at' => now()]);
        $this->actingAs(User::factory()->admin()->create());

        $this->delete($this->admin($request, "/files/{$seen->id}"))->assertForbidden();
        $this->delete($this->admin($request, "/files/{$new->id}"))->assertSessionHasNoErrors();
        Storage::disk('local')->assertMissing('a.webp');
    }

    public function test_only_spam_and_tests_can_be_deleted(): void
    {
        $spam = DesignRequest::factory()->create();
        $real = DesignRequest::factory()->at(RequestStatus::Designing)->create();
        $this->actingAs(User::factory()->admin()->create());

        $this->delete($this->admin($spam))->assertRedirect('/admin/requests');
        $this->delete($this->admin($real))->assertForbidden();
        $this->assertModelMissing($spam);
        $this->assertModelExists($real);
    }

    public function test_designer_with_jobs_cannot_delete_their_account(): void
    {
        $designer = User::factory()->approvedDesigner()->create();
        DesignRequest::factory()->at(RequestStatus::Delivered)->assigned($designer)->create();

        $this->actingAs($designer)->delete('/profile', ['password' => 'password']);
        $this->assertModelExists($designer);
    }

    public function test_opening_a_request_clears_the_new_activity_mark(): void
    {
        $request = DesignRequest::factory()->create();
        $this->post($request->trackingUrl(), ['action' => 'message', 'body' => 'Any news?'])->assertSessionHasNoErrors();
        $this->assertTrue($request->fresh()->isUnseen());
        $this->travel(1)->minutes();

        $this->actingAs(User::factory()->admin()->create())->get('/admin/requests?unseen=1')->assertSee($request->code());
        $this->get($this->admin($request))->assertOk()->assertSee('Any news?');
        $this->get('/admin/requests?unseen=1')->assertDontSee($request->code());
    }

    public function test_team_writes_down_a_request_at_the_counter(): void
    {
        $this->actingAs(User::factory()->staff(Permission::Requests)->create())->get('/admin/requests/create')->assertOk();
        $this->post('/admin/requests', ['name' => 'Walk in', 'phone' => '98200 12345', 'brief' => 'Two rings'])->assertRedirect($this->admin(DesignRequest::sole()));
        $this->assertFalse(DesignRequest::sole()->is_test);
    }

    public function test_quote_form_starts_with_the_owners_defaults(): void
    {
        $values = ['advance_percent' => 35, 'commission_percent' => 12, 'days' => 21, 'revisions' => 3, 'valid_days' => 14, 'terms' => 'Our house terms'];
        $this->actingAs(User::factory()->staff(Permission::Requests)->create())->put('/admin/quote-defaults', $values)->assertForbidden();
        $this->actingAs(User::factory()->admin()->create())->put('/admin/quote-defaults', $values)->assertSessionHasNoErrors();

        $this->get($this->admin(DesignRequest::factory()->create()))->assertSee('value="35"', false)->assertSee('value="12"', false)->assertSee('Our house terms');
    }
}
