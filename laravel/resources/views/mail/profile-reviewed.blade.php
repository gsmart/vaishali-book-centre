<x-mail::message>
# Hello {{ $profile->user->name }}

@if ($profile->status === App\Enums\ProfileStatus::Approved)
Your designer profile is approved. You can now send designs for review.
@elseif ($profile->status === App\Enums\ProfileStatus::Rejected)
We cannot accept your designer profile.
@else
Your designer profile needs a few changes before we can approve it.
@endif

@if ($profile->review_note)
**Note from us:** {{ $profile->review_note }}
@endif

<x-mail::button :url="route('admin.designers.show', $profile)">
Open my profile
</x-mail::button>
</x-mail::message>
