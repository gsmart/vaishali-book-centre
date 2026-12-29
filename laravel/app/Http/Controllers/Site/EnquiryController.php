<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreEnquiryRequest;
use App\Mail\EnquiryReceived;
use App\Models\Box;
use App\Models\Enquiry;
use Illuminate\Http\RedirectResponse;

class EnquiryController extends Controller
{
    public function store(StoreEnquiryRequest $request, Box $box): RedirectResponse
    {
        abort_unless($box->is_active, 404);

        $enquiry = new Enquiry($request->safe()->except('website'));
        $enquiry->box_id = $box->id;
        $enquiry->box_code = $box->code;
        $enquiry->save();

        // TODO(sms): SMS alert once the SMS provider is chosen.
        EnquiryReceived::notify($enquiry);

        return redirect()
            ->route('boxes.show', $box)
            ->with('enquiry_sent', 'Thank you. We have received your enquiry and will contact you soon.');
    }
}
