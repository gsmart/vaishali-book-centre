<x-app-layout>
    <x-slot name="header"><h2 class="font-semibold text-xl text-gray-800 leading-tight">Activity log</h2></x-slot>

    <div class="py-8">
        <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8">
            <p class="mb-4 text-sm text-gray-600">Changes to accounts, features and design approvals. Nobody can edit this list.</p>
            <form method="GET" class="mb-4 flex flex-wrap gap-2">
                <input type="search" name="q" value="{{ request('q') }}" placeholder="Search" aria-label="Search the activity log" class="border-gray-300 rounded-md shadow-sm text-sm">
                <x-secondary-button type="submit">Search</x-secondary-button>
            </form>
            @include('admin.activity.table')
            <div class="mt-4">{{ $activities->links() }}</div>
        </div>
    </div>
</x-app-layout>
