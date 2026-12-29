<x-app-layout>
    <x-slot name="header"><h2 class="font-semibold text-xl text-gray-800 leading-tight">Designer profiles</h2></x-slot>

    <div class="py-8">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <form method="GET" class="mb-4 flex flex-wrap gap-2">
                <input type="search" name="q" value="{{ request('q') }}" placeholder="Search name, email or speciality" aria-label="Search designers" class="border-gray-300 rounded-md shadow-sm text-sm">
                <select name="status" aria-label="Status" class="border-gray-300 rounded-md shadow-sm text-sm">
                    <option value="">All statuses</option>
                    @foreach (App\Enums\ProfileStatus::cases() as $option)
                        <option value="{{ $option->value }}" @selected($status === $option)>{{ $option->label() }}</option>
                    @endforeach
                </select>
                <x-secondary-button type="submit">Filter</x-secondary-button>
            </form>

            <div class="bg-white shadow-sm rounded-lg overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200 text-sm">
                    <thead class="bg-gray-50 text-left text-gray-600">
                        <tr><th class="px-4 py-3">Designer</th><th class="px-4 py-3">Public ID</th><th class="px-4 py-3">Speciality</th><th class="px-4 py-3">Status</th><th class="px-4 py-3">On the site</th><th class="px-4 py-3"></th></tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @forelse ($profiles as $profile)
                            <tr>
                                <td class="px-4 py-3">
                                    <div class="font-medium">{{ $profile->user->name }} @if ($profile->is_demo)<span class="ms-1 rounded bg-purple-100 px-1.5 py-0.5 text-xs font-medium text-purple-800">Demo</span>@endif</div>
                                    <div class="text-xs text-gray-500">{{ $profile->user->email }}</div>
                                </td>
                                <td class="px-4 py-3 whitespace-nowrap">{{ $profile->code() }}</td>
                                <td class="px-4 py-3">{{ $profile->specialisation ?: '-' }}</td>
                                <td class="px-4 py-3 whitespace-nowrap">@include('admin.partials.status-badge', ['status' => $profile->status])</td>
                                <td class="px-4 py-3">{{ $profile->isPublished() ? ($profile->user->isSuspended() ? 'Hidden (suspended)' : 'Yes') : 'No' }}</td>
                                <td class="px-4 py-3 text-right"><a href="{{ route('admin.designers.show', $profile) }}" class="text-indigo-600 hover:underline" aria-label="Open {{ $profile->user->name }}">Open</a></td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="px-4 py-6 text-center text-gray-500">No designers found.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="mt-4">{{ $profiles->links() }}</div>
        </div>
    </div>
</x-app-layout>
