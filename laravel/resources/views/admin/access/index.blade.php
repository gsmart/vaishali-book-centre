<x-app-layout>
    <x-slot name="header"><h2 class="font-semibold text-xl text-gray-800 leading-tight">Access</h2></x-slot>

    <div class="py-8">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <p class="mb-4 text-sm text-gray-600">What customers can open, and until when. To give new access, <a class="text-indigo-600 underline" href="{{ route('admin.orders.create') }}">add an order</a>.</p>
            <x-input-error :messages="$errors->all()" class="mb-4" />
            <form method="GET" class="mb-4 flex flex-wrap gap-3">
                <x-text-input name="q" :value="request('q')" placeholder="Customer or item" aria-label="Search" class="text-sm" />
                <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="ending" value="1" class="rounded border-gray-300" @checked(request()->boolean('ending'))> Ends in 30 days</label>
                <x-secondary-button type="submit">Filter</x-secondary-button>
            </form>
            <div class="bg-white shadow-sm rounded-lg overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200 text-sm">
                    <thead class="bg-gray-50 text-left text-gray-600"><tr>@foreach (['Customer', 'Opens', 'Order', 'State', 'Until', 'Change'] as $heading)<th class="px-4 py-3">{{ $heading }}</th>@endforeach</tr></thead>
                    <tbody class="divide-y divide-gray-100">
                        @forelse ($grants as $grant)
                            <tr class="align-top">
                                <td class="px-4 py-3">{{ $grant->user->name }}<div class="text-gray-500">{{ $grant->user->email }}</div></td>
                                <td class="px-4 py-3">{{ $grant->order->item_name }}</td>
                                <td class="px-4 py-3 whitespace-nowrap"><a class="text-indigo-600 hover:underline" href="{{ route('admin.orders.show', $grant->order) }}">{{ $grant->order->code() }}</a></td>
                                <td class="px-4 py-3 whitespace-nowrap">{{ $grant->state() }}</td>
                                <td class="px-4 py-3 whitespace-nowrap">{{ $grant->ends_at->local('d M Y') }}</td>
                                <td class="px-4 py-3">
                                    <details>
                                        <summary class="cursor-pointer text-indigo-600">Change</summary>
                                        <form method="POST" action="{{ route('admin.access.update', $grant) }}" class="mt-3 w-64 space-y-3">
                                            @csrf @method('PUT')
                                            <x-text-input name="ends_on" type="date" class="block w-full text-sm" aria-label="Until" :value="$grant->ends_at->local('Y-m-d')" />
                                            <x-text-input name="note" class="block w-full text-sm" maxlength="500" placeholder="Reason" aria-label="Reason" required />
                                            <div class="flex flex-wrap gap-2">
                                                <x-secondary-button type="submit" name="action" value="end">Save date</x-secondary-button>
                                                @if ($grant->revoked_at)<x-secondary-button type="submit" name="action" value="resume">Open again</x-secondary-button>
                                                @else<x-secondary-button type="submit" name="action" value="stop">Stop access</x-secondary-button>@endif
                                            </div>
                                        </form>
                                    </details>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="px-4 py-6 text-center text-gray-500">Nobody has access yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="mt-4">{{ $grants->links() }}</div>
        </div>
    </div>
</x-app-layout>
