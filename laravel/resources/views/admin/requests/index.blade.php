<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between gap-4">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">Design requests</h2>
            <a href="{{ route('admin.requests.create') }}" class="inline-flex items-center px-4 py-2 bg-gray-800 rounded-md text-xs font-semibold text-white uppercase tracking-widest hover:bg-gray-700">Add request</a>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <form method="GET" class="mb-4 flex flex-wrap gap-3">
                <x-text-input name="q" :value="request('q')" placeholder="Number, name or phone" aria-label="Search" class="text-sm" />
                <select name="status" aria-label="Status" class="border-gray-300 rounded-md shadow-sm text-sm">
                    <option value="">All statuses</option>
                    @foreach (App\Enums\RequestStatus::cases() as $option)
                        <option value="{{ $option->value }}" @selected($status === $option)>{{ $option->label() }} ({{ $counts[$option->value] ?? 0 }})</option>
                    @endforeach
                </select>
                <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="unseen" value="1" class="rounded border-gray-300" @checked(request()->boolean('unseen'))> New activity only</label>
                <x-secondary-button type="submit">Filter</x-secondary-button>
            </form>

            <div class="bg-white shadow-sm rounded-lg overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200 text-sm">
                    <thead class="bg-gray-50 text-left text-gray-600"><tr>@foreach (['Number', 'Customer', 'Wants', 'Designer', 'Price', 'Status', 'Received'] as $heading)<th class="px-4 py-3">{{ $heading }}</th>@endforeach</tr></thead>
                    <tbody class="divide-y divide-gray-100">
                        @forelse ($requests as $request)
                            <tr>
                                <td class="px-4 py-3 whitespace-nowrap">
                                    <a href="{{ route('admin.requests.show', $request) }}" class="font-medium text-indigo-600 hover:underline">{{ $request->code() }}</a>
                                    @if ($request->isUnseen())<span class="ms-1 rounded-full bg-indigo-600 px-2 py-0.5 text-xs text-white">New activity</span>@endif
                                    @if ($request->is_test)<span class="ms-1 rounded bg-purple-100 px-1.5 text-xs text-purple-800">Test</span>@endif
                                </td>
                                <td class="px-4 py-3">{{ $request->name }}<div class="text-gray-500">{{ $request->phone }}</div></td>
                                <td class="px-4 py-3">{{ $request->category?->name ?? 'Other' }}<div class="text-gray-500">{{ $request->styleLabel() }}</div></td>
                                <td class="px-4 py-3 whitespace-nowrap">{{ $request->designer?->code() ?? '-' }}</td>
                                <td class="px-4 py-3 whitespace-nowrap">{{ $request->price_paise ? App\Support\Money::format($request->price_paise) : '-' }}</td>
                                <td class="px-4 py-3 whitespace-nowrap">@include('admin.partials.status-badge', ['status' => $request->status])</td>
                                <td class="px-4 py-3 whitespace-nowrap text-gray-500">{{ $request->created_at->local('d M Y') }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="px-4 py-6 text-center text-gray-500">No design requests here.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="mt-4">{{ $requests->links() }}</div>
        </div>
    </div>
</x-app-layout>
