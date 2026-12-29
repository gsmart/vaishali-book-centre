<?php

namespace App\Http\Controllers\Admin;

use App\Enums\OutboxStatus;
use App\Http\Controllers\Controller;
use App\Models\Activity;
use App\Models\OutboxMessage;
use App\Services\Outbox;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\View\View;

/** Emails written by the site. Owner only, because they can contain password links. */
class OutboxController extends Controller
{
    public function __construct(private readonly Outbox $outbox) {}

    public function index(Request $request): View
    {
        $status = OutboxStatus::tryFrom((string) $request->query('status'));

        return view('admin.outbox.index', [
            'messages' => OutboxMessage::when($status, fn ($q) => $q->where('status', $status))->latest('id')->paginate(25)->withQueryString(),
            'status' => $status,
            'isSetUp' => $this->outbox->isSetUp(),
            'isSending' => $this->outbox->isSending(),
        ]);
    }

    public function show(OutboxMessage $message): View
    {
        return view('admin.outbox.show', ['message' => $message, 'isSending' => $this->outbox->isSending()]);
    }

    /** Send a waiting or failed email now. */
    public function update(OutboxMessage $message): RedirectResponse
    {
        if (! $this->outbox->isSending() || ! $message->canBeSent()) {
            return back()->with('error', 'This email cannot be sent now.');
        }

        $sent = $this->outbox->send($message);
        Activity::record("Sent the email \"{$message->subject}\" to {$message->recipient} from the Outbox".($sent ? '' : ' (failed)'));

        return $sent ? back()->with('status', 'Email sent.') : back()->with('error', 'The email could not be sent. The reason is shown below.');
    }

    /** Write a test email to the person who is logged in. */
    public function store(Request $request): RedirectResponse
    {
        Mail::raw('If you can read this, email from the Vaishali Book Centre site works.', fn ($mail) => $mail
            ->to($request->user()->email)->subject('Test email from Vaishali Book Centre'));

        return back()->with('status', 'Test email written. See its status below.');
    }
}
