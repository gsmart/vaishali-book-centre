@php $titles = ['customers' => 'Customers', 'designers' => 'Designers', 'team' => 'Team']; @endphp
<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">{{ $titles[$group] }}</h2>
            <a href="{{ route('admin.users.create', ['role' => ['customers' => 'jeweller', 'designers' => 'designer', 'team' => 'staff'][$group]]) }}" class="inline-flex items-center px-4 py-2 bg-gray-800 rounded-md text-xs font-semibold text-white uppercase tracking-widest hover:bg-gray-700">Add account</a>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <form method="GET" class="mb-4 flex flex-wrap gap-2">
                <input type="hidden" name="group" value="{{ $group }}">
                <input type="search" name="q" value="{{ request('q') }}" placeholder="Search name, email or phone" aria-label="Search name, email or phone" class="border-gray-300 rounded-md shadow-sm text-sm">
                <select name="status" aria-label="Status" class="border-gray-300 rounded-md shadow-sm text-sm">
                    <option value="">All statuses</option>
                    @foreach (App\Enums\AccountStatus::cases() as $option)
                        <option value="{{ $option->value }}" @selected($status === $option)>{{ $option->label() }}</option>
                    @endforeach
                </select>
                <x-secondary-button type="submit">Filter</x-secondary-button>
            </form>

            <div class="bg-white shadow-sm rounded-lg overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200 text-sm">
                    <thead class="bg-gray-50 text-left text-gray-600">
                        <tr>
                            <th class="px-4 py-3">Name</th>
                            <th class="px-4 py-3">Phone</th>
                            @if ($group === 'team')<th class="px-4 py-3">Can manage</th>@endif
                            @if ($group === 'designers')<th class="px-4 py-3">Designs</th>@endif
                            <th class="px-4 py-3">Status</th>
                            <th class="px-4 py-3">Last login</th>
                            <th class="px-4 py-3"></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @forelse ($users as $account)
                            <tr>
                                <td class="px-4 py-3"><div class="font-medium">{{ $account->name }}</div><div class="text-xs text-gray-500">{{ $account->email }}</div></td>
                                <td class="px-4 py-3 whitespace-nowrap">{{ $account->phone ?: '-' }}</td>
                                @if ($group === 'team')<td class="px-4 py-3">{{ $account->isAdmin() ? 'Everything (owner)' : ($account->permissions?->map(fn ($p) => ucfirst($p->value))->join(', ') ?: 'Nothing yet') }}</td>@endif
                                @if ($group === 'designers')<td class="px-4 py-3">{{ $account->designs_count }}</td>@endif
                                <td class="px-4 py-3">@include('admin.partials.status-badge', ['status' => $account->status])</td>
                                <td class="px-4 py-3 whitespace-nowrap">{{ $account->last_login_at?->local() ?? 'Never' }}</td>
                                <td class="px-4 py-3 text-right"><a href="{{ route('admin.users.edit', $account) }}" class="text-indigo-600 hover:underline" aria-label="Open {{ $account->name }}">Open</a></td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="px-4 py-6 text-center text-gray-500">No accounts found.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="mt-4">{{ $users->links() }}</div>
        </div>
    </div>
</x-app-layout>
