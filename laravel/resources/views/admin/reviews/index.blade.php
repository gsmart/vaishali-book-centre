<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">Reviews</h2>
    </x-slot>

    <div class="py-8">
        <div class="max-w-5xl mx-auto sm:px-6 lg:px-8">
            <div class="mb-4 flex gap-2">
                <a href="{{ route('admin.reviews.index') }}" class="px-3 py-1.5 rounded-md text-sm {{ $approved ? 'bg-white text-gray-700 shadow-sm' : 'bg-gray-800 text-white' }}">Waiting</a>
                <a href="{{ route('admin.reviews.index', ['status' => 'approved']) }}" class="px-3 py-1.5 rounded-md text-sm {{ $approved ? 'bg-gray-800 text-white' : 'bg-white text-gray-700 shadow-sm' }}">On the site</a>
            </div>

            <div class="bg-white shadow-sm sm:rounded-lg divide-y divide-gray-100 text-sm">
                @forelse ($reviews as $review)
                    <div class="p-4">
                        <div class="flex flex-wrap justify-between gap-2">
                            <div>
                                <strong>{{ $review->rating }} out of 5</strong> by {{ $review->user->name }}
                                <span class="text-gray-500">on {{ $review->reviewable->title }}, {{ $review->created_at->format('j M Y') }}</span>
                            </div>
                            <div class="whitespace-nowrap">
                                <form method="POST" action="{{ route('admin.reviews.update', $review) }}" class="inline">
                                    @csrf @method('PUT')
                                    <button class="text-indigo-600 hover:underline">{{ $approved ? 'Hide' : 'Approve' }}</button>
                                </form>
                                <form method="POST" action="{{ route('admin.reviews.destroy', $review) }}" class="inline" onsubmit="return confirm('Delete this review?')">
                                    @csrf @method('DELETE')
                                    <button class="ms-3 text-red-600 hover:underline">Delete</button>
                                </form>
                            </div>
                        </div>
                        <p class="mt-2 text-gray-700 whitespace-pre-line">{{ $review->comment }}</p>
                    </div>
                @empty
                    <p class="px-4 py-6 text-center text-gray-500">{{ $approved ? 'No reviews on the site yet.' : 'No reviews waiting.' }}</p>
                @endforelse
            </div>
            <div class="mt-4">{{ $reviews->links() }}</div>
        </div>
    </div>
</x-app-layout>
