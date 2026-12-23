@php $isAdmin = auth()->user()->isAdmin(); @endphp
<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">{{ $isAdmin ? 'Designs' : 'My designs' }}</h2>
            @can('create', App\Models\Design::class)
                <a href="{{ route('admin.designs.create') }}" class="inline-flex items-center px-4 py-2 bg-gray-800 rounded-md text-xs font-semibold text-white uppercase tracking-widest hover:bg-gray-700">Add design</a>
            @endcan
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <form method="GET" class="mb-4 flex flex-wrap gap-2">
                <input type="search" name="q" value="{{ request('q') }}" placeholder="Search title or design ID" class="border-gray-300 rounded-md shadow-sm text-sm">
                <select name="status" class="border-gray-300 rounded-md shadow-sm text-sm">
                    <option value="">All statuses</option>
                    @foreach (App\Enums\DesignStatus::cases() as $option)
                        <option value="{{ $option->value }}" @selected($status === $option)>{{ $option->label() }}</option>
                    @endforeach
                </select>
                <x-secondary-button type="submit">Filter</x-secondary-button>
            </form>

            <div class="bg-white shadow-sm sm:rounded-lg overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200 text-sm">
                    <thead class="bg-gray-50 text-left text-gray-600">
                        <tr>
                            <th class="px-4 py-3">Design</th>
                            <th class="px-4 py-3">Category</th>
                            @if ($isAdmin)<th class="px-4 py-3">Designer</th>@endif
                            <th class="px-4 py-3">Price</th>
                            <th class="px-4 py-3">Status</th>
                            <th class="px-4 py-3"></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @forelse ($designs as $design)
                            <tr>
                                <td class="px-4 py-3">
                                    <div class="flex items-center gap-3">
                                        @if ($design->preview_image)
                                            <img src="{{ Storage::disk(config('filesystems.uploads'))->url($design->preview_image) }}" alt="" class="h-10 w-10 rounded object-cover">
                                        @endif
                                        <div>
                                            <a href="{{ route('admin.designs.show', $design) }}" class="font-medium hover:underline">{{ $design->title }}</a>
                                            <div class="text-xs text-gray-500">{{ $design->code }}</div>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-4 py-3">{{ $design->category->name }}</td>
                                @if ($isAdmin)<td class="px-4 py-3">{{ $design->designer->name }}</td>@endif
                                <td class="px-4 py-3">{{ $design->formattedPrice() }}</td>
                                <td class="px-4 py-3">@include('admin.partials.status-badge', ['status' => $design->status])</td>
                                <td class="px-4 py-3 text-right whitespace-nowrap">
                                    @can('update', $design)
                                        <a href="{{ route('admin.designs.edit', $design) }}" class="text-indigo-600 hover:underline">Edit</a>
                                    @endcan
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="px-4 py-6 text-center text-gray-500">No designs yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="mt-4">{{ $designs->links() }}</div>
        </div>
    </div>
</x-app-layout>
