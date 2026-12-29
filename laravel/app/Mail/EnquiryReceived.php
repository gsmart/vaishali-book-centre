<?php

namespace App\Mail;

use App\Models\Enquiry;
use App\Support\Settings;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

class EnquiryReceived extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public Enquiry $enquiry) {}

    /**
     * Email the agreed recipient, if one is set. Sent immediately because shared
     * hosting often has no queue worker. A mail failure must not lose the enquiry.
     */
    public static function notify(Enquiry $enquiry): void
    {
        if (! $to = app(Settings::class)->enquiryEmail()) {
            return;
        }

        try {
            Mail::to($to)->send(new self($enquiry));
        } catch (Throwable $e) {
            Log::error('Enquiry email failed', ['enquiry_id' => $enquiry->id, 'error' => $e->getMessage()]);
        }
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: $this->enquiry->box_code ? 'New box enquiry for '.$this->enquiry->box_code : 'New website enquiry',
            replyTo: $this->enquiry->email ? [$this->enquiry->email] : [],
        );
    }

    public function content(): Content
    {
        return new Content(markdown: 'mail.enquiry-received');
    }
}
