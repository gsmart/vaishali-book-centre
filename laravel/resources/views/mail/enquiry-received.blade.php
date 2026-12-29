<x-mail::message>
# {{ $enquiry->box_code ? 'New box enquiry' : 'New website enquiry' }}

@if ($enquiry->box_code)
**Box:** {{ $enquiry->box?->name ?? 'Deleted box' }} ({{ $enquiry->box_code }})
@endif

**Name:** {{ $enquiry->name }}

**Phone:** {{ $enquiry->phone }}

@if ($enquiry->email)
**Email:** {{ $enquiry->email }}
@endif

@if ($enquiry->quantity)
**Quantity:** {{ $enquiry->quantity }}
@endif

@if ($enquiry->message)
**Message:**

{{ $enquiry->message }}
@endif

<x-mail::button :url="route('admin.enquiries.show', $enquiry)">
Open enquiry
</x-mail::button>
</x-mail::message>
