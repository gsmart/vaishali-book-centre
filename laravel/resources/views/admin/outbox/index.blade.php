<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">Outbox</h2>
            <form method="POST" action="{{ route('admin.outbox.store') }}">@csrf<x-secondary-button type="submit">Send me a test email</x-secondary-button></form>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8">
            @unless ($isSending)
                <p class="mb-4 rounded-md border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900">
                    {{ $isSetUp ? 'Email sending is switched off under Features.' : 'No mail account is connected yet.' }} Emails are kept here. Open one to send it on WhatsApp instead.
                </p>
            @endunless

            <nav class="mb-4 flex gap-4 text-sm" aria-label="Status">
                @foreach ([null, ...App\Enums\OutboxStatus::cases()] as $option)
                    <a href="{{ route('admin.outbox.index', array_filter(['status' => $option?->value])) }}" @if ($option === $status) aria-current="page" @endif
                        class="pb-1 border-b-2 {{ $option === $status ? 'border-gray-800 font-medium text-gray-900' : 'border-transparent text-gray-500 hover:text-gray-800' }}">{{ $option?->label() ?? 'All' }}</a>
                @endforeach
            </nav>

            <div class="bg-white shadow-sm rounded-lg overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200 text-sm">
                    <thead class="bg-gray-50 text-left text-gray-600"><tr><th class="px-4 py-3">Subject</th><th class="px-4 py-3">To</th><th class="px-4 py-3">Status</th><th class="px-4 py-3">Written</th></tr></thead>
                    <tbody class="divide-y divide-gray-100">
                        @forelse ($messages as $message)
                            <tr>
                                <td class="px-4 py-3"><a href="{{ route('admin.outbox.show', $message) }}" class="font-medium hover:underline">{{ $message->subject }}</a></td>
                                <td class="px-4 py-3">{{ $message->recipient }}</td>
                                <td class="px-4 py-3">@include('admin.partials.status-badge', ['status' => $message->status])</td>
                                <td class="px-4 py-3 whitespace-nowrap">{{ $message->created_at->local() }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="px-4 py-6 text-center text-gray-500">No emails here.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="mt-4">{{ $messages->links() }}</div>
        </div>
    </div>
</x-app-layout>
