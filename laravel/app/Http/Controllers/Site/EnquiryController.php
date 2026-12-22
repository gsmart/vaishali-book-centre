<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreEnquiryRequest;
use App\Mail\EnquiryReceived;
use App\Models\Box;
use App\Models\Enquiry;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

class EnquiryController extends Controller
{
    public function store(StoreEnquiryRequest $request, Box $box): RedirectResponse
    {
        abort_unless($box->is_active, 404);

        $enquiry = new Enquiry($request->safe()->except('website'));
        $enquiry->box_id = $box->id;
        $enquiry->box_code = $box->code;
        $enquiry->save();

        // Notify the agreed recipient by email. Sent immediately because shared
        // hosting often has no queue worker. A mail failure must not lose the enquiry.
        // TODO(sms): SMS alert once the SMS provider is chosen.
        if ($to = config('vbc.enquiry_notify_email')) {
            try {
                Mail::to($to)->send(new EnquiryReceived($enquiry));
            } catch (Throwable $e) {
                Log::error('Enquiry email failed', ['enquiry_id' => $enquiry->id, 'error' => $e->getMessage()]);
            }
        }

        return redirect()
            ->route('boxes.show', $box)
            ->with('enquiry_sent', 'Thank you. We have received your enquiry and will contact you soon.');
    }
}
