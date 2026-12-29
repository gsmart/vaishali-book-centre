{{-- A conversation. $messages, $thread, $label, $them: name of the other side --}}
<section class="bg-white shadow-sm rounded-lg p-6 text-sm" @if ($thread === 'designer') id="designer-messages" @endif>
    <h3 class="font-semibold text-gray-800">{{ $label }}</h3>
    <div class="mt-3 space-y-3">
        @forelse ($messages as $message)
            <div @class(['rounded-md p-3 max-w-[85%]', 'bg-indigo-50 ms-auto' => $message->from_team === auth()->user()->isTeam(), 'bg-gray-100' => $message->from_team !== auth()->user()->isTeam()])>
                <p class="whitespace-pre-line break-words text-gray-900">{{ $message->body }}</p>
                <p class="mt-1 text-xs text-gray-600">{{ $message->from_team ? 'VBC' : $them }}, {{ $message->created_at->local() }}</p>
            </div>
        @empty
            <p class="text-gray-500">No messages yet.</p>
        @endforelse
    </div>
    <form method="POST" action="{{ route('admin.requests.messages', $request) }}" class="mt-4 space-y-2">
        @csrf<input type="hidden" name="thread" value="{{ $thread }}">
        <textarea name="body" rows="3" maxlength="2000" required aria-label="{{ $label }}" class="block w-full border-gray-300 rounded-md shadow-sm text-sm">{{ old('thread') === $thread ? old('body') : '' }}</textarea>
        @if (old('thread') === $thread)<x-input-error :messages="$errors->get('body')" />@endif
        <x-secondary-button type="submit">Send</x-secondary-button>
    </form>
</section>
