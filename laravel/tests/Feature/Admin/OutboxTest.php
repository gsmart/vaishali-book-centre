<?php

namespace Tests\Feature\Admin;

use App\Enums\Feature;
use App\Enums\OutboxStatus;
use App\Models\OutboxMessage;
use App\Models\User;
use App\Support\Settings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class OutboxTest extends TestCase
{
    use RefreshDatabase;

    /** A working mail account, except that nothing leaves this computer. */
    private function connectMail(): void
    {
        config(['mail.mailers.outbox.via' => 'fake', 'mail.mailers.fake' => ['transport' => 'array']]);
    }

    private function delivered(): int
    {
        return Mail::mailer('fake')->getSymfonyTransport()->messages()->count();
    }

    public function test_without_a_mail_account_emails_wait_and_the_visitor_is_told_what_to_do(): void
    {
        $user = User::factory()->create(['phone' => '9820012345']);
        $this->post('/forgot-password', ['email' => $user->email])->assertSessionHas('status', fn ($status) => str_contains($status, 'Please call'));

        $message = OutboxMessage::sole();
        $this->assertSame(OutboxStatus::Waiting, $message->status);
        $this->assertStringContainsString('/reset-password/', $message->html);
        $this->assertStringNotContainsString('reset-password', DB::table('outbox_messages')->value('html'));

        $this->actingAs(User::factory()->admin()->create());
        $message->forceFill(['created_at' => '2026-12-31 20:00:00'])->save(); // UTC
        $this->get('/admin/outbox')->assertOk()->assertSee($message->subject)->assertSee('01 Jan 2027, 01:30');
        $this->get("/admin/outbox/{$message->id}")->assertOk()->assertSee('https://wa.me/919820012345?text=', false);
        $this->put("/admin/outbox/{$message->id}")->assertSessionHas('error');
    }

    public function test_a_connected_account_sends_and_the_password_link_is_not_kept(): void
    {
        $this->connectMail();
        $user = User::factory()->create();
        $this->post('/forgot-password', ['email' => $user->email])->assertSessionHas('status', __('passwords.sent'));

        $message = OutboxMessage::sole();
        $this->assertSame(1, $this->delivered());
        $this->assertSame(OutboxStatus::Sent, $message->status);
        $this->assertNull($message->raw);
        $this->assertDoesNotMatchRegularExpression('~/reset-password/(?!removed)~', $message->html.$message->text);
    }

    public function test_the_email_switch_holds_mail_and_the_owner_sends_it_later(): void
    {
        $this->connectMail();
        app(Settings::class)->set(Feature::Email->settingKey(), 'off');
        $this->actingAs(User::factory()->admin()->create())->post('/admin/outbox')->assertRedirect();
        $this->assertSame(0, $this->delivered());

        app(Settings::class)->set(Feature::Email->settingKey(), 'live');
        $message = OutboxMessage::sole();
        $this->put("/admin/outbox/{$message->id}")->assertSessionHas('status', 'Email sent.');
        $this->assertSame(1, $this->delivered());

        $this->put("/admin/outbox/{$message->id}")->assertSessionHas('error');
        $this->assertSame(1, $this->delivered());
    }

    public function test_a_mail_server_problem_is_recorded_and_does_not_break_the_page(): void
    {
        config(['mail.mailers.outbox.via' => 'smtp', 'mail.mailers.smtp.host' => '127.0.0.1', 'mail.mailers.smtp.port' => 1]);
        app(Settings::class)->set('enquiry_email', 'orders@example.com');

        $this->post('/contact', ['name' => 'Ravi', 'phone' => '9820012345', 'message' => 'Please call me'])->assertSessionHasNoErrors()->assertRedirect();

        $message = OutboxMessage::sole();
        $this->assertSame(OutboxStatus::Failed, $message->status);
        $this->assertNotEmpty($message->error);
        $this->assertTrue($message->canBeSent());
    }
}
