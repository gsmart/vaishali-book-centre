<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between gap-4">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">Digital catalogues</h2>
            <a href="{{ route('admin.digital-titles.create') }}" class="inline-flex items-center px-4 py-2 bg-gray-800 rounded-md text-xs font-semibold text-white uppercase tracking-widest hover:bg-gray-700">Add title</a>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <form method="GET" class="mb-4 flex flex-wrap gap-3">
                <x-text-input name="q" :value="request('q')" placeholder="Title or edition" aria-label="Search" class="text-sm" />
                <x-secondary-button type="submit">Search</x-secondary-button>
            </form>
            <div class="bg-white shadow-sm rounded-lg overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200 text-sm">
                    <thead class="bg-gray-50 text-left text-gray-600"><tr>@foreach (['Title', 'Collection', 'Price', 'Pages', 'On the site', 'Orders', ''] as $heading)<th class="px-4 py-3">{{ $heading }}</th>@endforeach</tr></thead>
                    <tbody class="divide-y divide-gray-100">
                        @forelse ($titles as $title)
                            <tr>
                                <td class="px-4 py-3 font-medium">{{ $title->title }} @if ($title->is_demo)<span class="ms-1 rounded bg-purple-100 px-1.5 text-xs text-purple-800">Demo</span>@endif<div class="font-normal text-gray-500">{{ $title->edition }}</div></td>
                                <td class="px-4 py-3">{{ $title->category?->fullName() ?? '-' }}</td>
                                <td class="px-4 py-3 whitespace-nowrap">{{ $title->is_free ? 'Free (Archive)' : App\Support\Money::format($title->price_paise) }}</td>
                                <td class="px-4 py-3 whitespace-nowrap">{{ $title->pages_ready }} of {{ $title->pages_total }}</td>
                                <td class="px-4 py-3">@if ($title->is_active && ! $title->missing()) Yes @elseif ($title->missing()) <span class="text-amber-700">Missing: {{ implode(', ', $title->missing()) }}</span> @else Hidden @endif</td>
                                <td class="px-4 py-3">{{ $title->orders_count }}</td>
                                <td class="px-4 py-3 text-right whitespace-nowrap">
                                    @if ($title->pages_ready && App\Enums\Feature::DigitalLibrary->isOpen())<a href="{{ route('digital.read', $title) }}" class="me-3 text-indigo-600 hover:underline">Read</a>@endif
                                    <a href="{{ route('admin.digital-titles.edit', $title) }}" class="text-indigo-600 hover:underline">Edit</a>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="px-4 py-6 text-center text-gray-500">No digital catalogues yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="mt-4">{{ $titles->links() }}</div>
        </div>
    </div>
</x-app-layout>
