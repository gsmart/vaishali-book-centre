<x-mail::message>
# {{ $title }}

{{ $text }}

**Request:** {{ $designRequest->code() }}

<x-mail::button :url="$url">
Open
</x-mail::button>
</x-mail::message>
