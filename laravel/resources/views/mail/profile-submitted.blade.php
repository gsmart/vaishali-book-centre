<x-mail::message>
# Designer profile to approve

{{ $profile->user->name }} ({{ $profile->code() }}) sent their profile for approval.

<x-mail::button :url="route('admin.designers.show', $profile)">
Open profile
</x-mail::button>
</x-mail::message>
