<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreContactRequest;
use App\Mail\EnquiryReceived;
use App\Models\Enquiry;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

/** Contact page. Messages are stored as enquiries without a box. */
class ContactController extends Controller
{
    public function show(Request $request): View
    {
        $about = Str::limit($request->string('about')->squish()->toString(), 200, '');

        return view('site.contact', ['message' => $about === '' ? '' : "I would like to know more about: {$about}\n"]);
    }

    public function store(StoreContactRequest $request): RedirectResponse
    {
        $enquiry = Enquiry::create($request->safe()->only(['name', 'phone', 'email', 'message']));
        EnquiryReceived::notify($enquiry);

        return redirect()->route('contact')
            ->with('enquiry_sent', 'Thank you. We have received your message and will contact you soon.');
    }
}
