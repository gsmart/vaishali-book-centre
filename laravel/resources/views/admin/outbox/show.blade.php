@php $isWaiting = $message->canBeSent(); @endphp
<x-app-layout>
    <x-slot name="header"><h2 class="font-semibold text-xl text-gray-800 leading-tight">{{ $message->subject }}</h2></x-slot>

    <div class="py-8">
        <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 space-y-5 text-sm">
            <dl class="flex flex-wrap gap-x-10 gap-y-3">
                <div><dt class="text-gray-500">To</dt><dd>{{ $message->recipient }}</dd></div>
                <div><dt class="text-gray-500">Status</dt><dd>@include('admin.partials.status-badge', ['status' => $message->status])</dd></div>
                <div><dt class="text-gray-500">{{ $message->sent_at ? 'Sent' : 'Written' }}</dt><dd>{{ ($message->sent_at ?? $message->created_at)->local() }}</dd></div>
            </dl>
            @if ($message->error)<p class="rounded-md border border-red-200 bg-red-50 px-4 py-3 text-red-800">{{ $message->error }}</p>@endif

            @if ($isWaiting)
                <div class="flex flex-wrap items-center gap-2" x-data="{ copied: false }">
                    <form method="POST" action="{{ route('admin.outbox.update', $message) }}">
                        @csrf @method('PUT')
                        <x-primary-button class="disabled:opacity-40" :disabled="! $isSending">Send email now</x-primary-button>
                    </form>
                    <textarea x-ref="text" readonly hidden>{{ $message->text }}</textarea>
                    <x-secondary-button @click="navigator.clipboard.writeText($refs.text.value).then(() => copied = true)"><span x-text="copied ? 'Copied' : 'Copy text'">Copy text</span></x-secondary-button>
                    <a href="{{ App\Support\WhatsApp::url($message->phone(), trim((string) $message->text)) }}" target="_blank" rel="noopener noreferrer" class="inline-flex items-center px-4 py-2 bg-green-700 rounded-md text-xs font-semibold text-white uppercase tracking-widest hover:bg-green-800">WhatsApp</a>
                </div>
                @unless ($isSending)<p class="text-gray-600">Email is not working now, so use WhatsApp or copy the text.</p>@endunless
            @endif

            {{-- sandbox without allow-scripts: the email can show but not run anything --}}
            <iframe sandbox="allow-same-origin" title="Email" srcdoc="{{ $message->html ?? nl2br(e($message->text)) }}" class="h-[36rem] w-full rounded-lg border border-gray-200 bg-white"></iframe>
            <a href="{{ route('admin.outbox.index') }}" class="inline-block text-gray-600 hover:underline">&larr; Outbox</a>
        </div>
    </div>
</x-app-layout>
