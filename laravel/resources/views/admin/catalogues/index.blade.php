<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">Catalogue</h2>
            <a href="{{ route('admin.catalogues.create') }}" class="inline-flex items-center px-4 py-2 bg-gray-800 rounded-md text-xs font-semibold text-white uppercase tracking-widest hover:bg-gray-700">Add catalogue</a>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <form method="GET" class="mb-4 flex flex-wrap gap-2">
                <input type="search" name="q" value="{{ request('q') }}" placeholder="Search title or code" class="border-gray-300 rounded-md shadow-sm text-sm">
                <x-secondary-button type="submit">Search</x-secondary-button>
            </form>

            <div class="bg-white shadow-sm sm:rounded-lg overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200 text-sm">
                    <thead class="bg-gray-50 text-left text-gray-600">
                        <tr>
                            <th class="px-4 py-3">Catalogue</th>
                            <th class="px-4 py-3">Formats</th>
                            <th class="px-4 py-3">Price</th>
                            <th class="px-4 py-3">Sold</th>
                            <th class="px-4 py-3">Status</th>
                            <th class="px-4 py-3"></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @forelse ($catalogues as $catalogue)
                            <tr>
                                <td class="px-4 py-3">
                                    <div class="flex items-center gap-3">
                                        <img src="{{ $catalogue->previewUrl() }}" alt="" class="h-10 w-10 rounded object-cover">
                                        <div>
                                            <a href="{{ route('admin.catalogues.edit', $catalogue) }}" class="font-medium hover:underline">{{ $catalogue->title }}</a>
                                            <div class="text-xs text-gray-500">{{ $catalogue->code }}</div>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-4 py-3">{{ $catalogue->designTypes->pluck('name')->join(', ') ?: '-' }}</td>
                                <td class="px-4 py-3">{{ $catalogue->price_paise ? $catalogue->formattedPrice() : '-' }}</td>
                                <td class="px-4 py-3">{{ $catalogue->sold_count }}</td>
                                <td class="px-4 py-3">{{ $catalogue->is_active ? 'Shown' : 'Hidden' }}{{ $catalogue->is_featured ? ', featured' : '' }}</td>
                                <td class="px-4 py-3 text-right whitespace-nowrap">
                                    @if ($catalogue->is_active)<a href="{{ $catalogue->url() }}" class="text-gray-600 hover:underline">View</a>@endif
                                    <a href="{{ route('admin.catalogues.edit', $catalogue) }}" class="ms-3 text-indigo-600 hover:underline">Edit</a>
                                    <form method="POST" action="{{ route('admin.catalogues.destroy', $catalogue) }}" class="inline" onsubmit="return confirm('Delete this catalogue, its images and its reviews?')">
                                        @csrf @method('DELETE')
                                        <button class="ms-3 text-red-600 hover:underline">Delete</button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="px-4 py-6 text-center text-gray-500">No catalogues yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="mt-4">{{ $catalogues->links() }}</div>
        </div>
    </div>
</x-app-layout>
