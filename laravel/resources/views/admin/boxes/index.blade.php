<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">Jewellery boxes</h2>
            <a href="{{ route('admin.boxes.create') }}" class="inline-flex items-center px-4 py-2 bg-gray-800 rounded-md text-xs font-semibold text-white uppercase tracking-widest hover:bg-gray-700">Add box</a>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <form method="GET" class="mb-4 flex flex-wrap gap-2">
                <input type="search" name="q" value="{{ request('q') }}" placeholder="Search name or code" class="border-gray-300 rounded-md shadow-sm text-sm">
                <select name="category" class="border-gray-300 rounded-md shadow-sm text-sm">
                    <option value="">All categories</option>
                    @foreach ($categories as $category)
                        <option value="{{ $category->id }}" @selected((string) request('category') === (string) $category->id)>{{ $category->fullName() }}</option>
                    @endforeach
                </select>
                <x-secondary-button type="submit">Filter</x-secondary-button>
            </form>

            <div class="bg-white shadow-sm sm:rounded-lg overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200 text-sm">
                    <thead class="bg-gray-50 text-left text-gray-600">
                        <tr>
                            <th class="px-4 py-3">Box</th>
                            <th class="px-4 py-3">Category</th>
                            <th class="px-4 py-3">Material</th>
                            <th class="px-4 py-3">Enquiries</th>
                            <th class="px-4 py-3">On site</th>
                            <th class="px-4 py-3"></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @forelse ($boxes as $box)
                            <tr>
                                <td class="px-4 py-3">
                                    <div class="flex items-center gap-3">
                                        @if ($box->image)
                                            <img src="{{ Storage::disk(config('filesystems.uploads'))->url($box->image) }}" alt="" class="h-10 w-10 rounded object-cover">
                                        @endif
                                        <div>
                                            <div class="font-medium">{{ $box->name }} @if ($box->is_featured)<span class="text-xs text-amber-700">Featured</span>@endif</div>
                                            <div class="text-xs text-gray-500">{{ $box->code }}</div>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-4 py-3">{{ $box->category->fullName() }}</td>
                                <td class="px-4 py-3">{{ $box->material }}</td>
                                <td class="px-4 py-3">{{ $box->enquiries_count }}</td>
                                <td class="px-4 py-3">
                                    @if ($box->is_active)
                                        <a href="{{ route('boxes.show', $box) }}" target="_blank" class="text-indigo-600 hover:underline">View</a>
                                    @else
                                        Hidden
                                    @endif
                                </td>
                                <td class="px-4 py-3 text-right whitespace-nowrap">
                                    <a href="{{ route('admin.boxes.edit', $box) }}" class="text-indigo-600 hover:underline">Edit</a>
                                    <form method="POST" action="{{ route('admin.boxes.destroy', $box) }}" class="inline" onsubmit="return confirm('Delete this box? Its enquiries are kept.')">
                                        @csrf @method('DELETE')
                                        <button class="ms-3 text-red-600 hover:underline">Delete</button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="px-4 py-6 text-center text-gray-500">No boxes yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="mt-4">{{ $boxes->links() }}</div>
        </div>
    </div>
</x-app-layout>
