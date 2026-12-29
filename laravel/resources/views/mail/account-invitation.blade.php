<x-mail::message>
# Hello {{ $user->name }}

Choose a password for your Vaishali Book Centre account ({{ $user->email }}). The link works once and expires in 3 days.

<x-mail::button :url="$url">
Choose password
</x-mail::button>
</x-mail::message>
