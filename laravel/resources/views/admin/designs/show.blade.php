<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                {{ $design->title }} <span class="text-sm font-normal text-gray-500">{{ $design->code }}</span>
            </h2>
            <div class="flex items-center gap-3">
                @can('update', $design)
                    <a href="{{ route('admin.designs.edit', $design) }}" class="text-sm text-indigo-600 hover:underline">Edit</a>
                @endcan
                @can('delete', $design)
                    <form method="POST" action="{{ route('admin.designs.destroy', $design) }}" onsubmit="return confirm('Delete this design?')">
                        @csrf @method('DELETE')
                        <button class="text-sm text-red-600 hover:underline">Delete</button>
                    </form>
                @endcan
            </div>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-5xl mx-auto sm:px-6 lg:px-8 grid gap-6 md:grid-cols-3">
            <div class="md:col-span-2 bg-white shadow-sm sm:rounded-lg p-6 space-y-4">
                @if ($design->preview_image)
                    <img src="{{ $design->previewUrl() }}" alt="{{ $design->title }}" class="max-h-80 rounded">
                @endif
                @if ($design->images->isNotEmpty())
                    <div class="flex flex-wrap gap-3">
                        @foreach ($design->images as $image)<img src="{{ $image->url() }}" alt="" class="h-24 rounded">@endforeach
                    </div>
                @endif
                <dl class="grid grid-cols-2 gap-4 text-sm">
                    <div><dt class="text-gray-500">Category</dt><dd>{{ $design->category->fullName() }}</dd></div>
                    <div><dt class="text-gray-500">Price</dt><dd>{{ $design->formattedPrice() }}</dd></div>
                    <div><dt class="text-gray-500">Designer</dt><dd>{{ $design->designer->name }}</dd></div>
                    <div><dt class="text-gray-500">Status</dt><dd>@include('admin.partials.status-badge', ['status' => $design->status])</dd></div>
                    <div><dt class="text-gray-500">Available formats</dt><dd>{{ $design->designTypes->pluck('name')->join(', ') ?: '-' }}</dd></div>
                </dl>
                @if ($design->description)
                    <div><h3 class="text-sm text-gray-500">Description</h3><p class="mt-1 whitespace-pre-line">{{ $design->description }}</p></div>
                @endif
                @if ($design->specifications)
                    <div><h3 class="text-sm text-gray-500">Specifications</h3><p class="mt-1 whitespace-pre-line">{{ $design->specifications }}</p></div>
                @endif
            </div>

            <div class="bg-white shadow-sm sm:rounded-lg p-6 space-y-4 text-sm">
                <h3 class="font-semibold">Review</h3>
                @if ($design->review_note)
                    <p class="rounded bg-red-50 p-3 text-red-800">{{ $design->review_note }}</p>
                @endif
                @if ($design->submitted_at)<p class="text-gray-500">Submitted {{ $design->submitted_at->diffForHumans() }}</p>@endif
                @if ($design->reviewed_at)<p class="text-gray-500">Reviewed {{ $design->reviewed_at->diffForHumans() }}</p>@endif

                @can('submit', $design)
                    <form method="POST" action="{{ route('admin.designs.submit', $design) }}">
                        @csrf
                        <x-primary-button>Submit for review</x-primary-button>
                    </form>
                @endcan

                @if (auth()->id() === $design->designer_id && $design->status->editableByDesigner() && $design->designer->designerProfile?->isPublished() === false)
                    <p>You can send designs for review once <a class="text-indigo-600 underline" href="{{ route('admin.designers.index') }}">your profile</a> is approved.</p>
                @endif

                @can('review', $design)
                    @if ($design->status !== App\Enums\DesignStatus::Approved)
                        <form method="POST" action="{{ route('admin.designs.approve', $design) }}">
                            @csrf
                            <x-primary-button>Approve</x-primary-button>
                        </form>
                    @endif
                    @if ($design->status !== App\Enums\DesignStatus::Rejected)
                        <form method="POST" action="{{ route('admin.designs.reject', $design) }}" class="space-y-2">
                            @csrf
                            <textarea name="review_note" rows="3" required placeholder="What should the designer change?" class="block w-full border-gray-300 rounded-md shadow-sm">{{ old('review_note') }}</textarea>
                            <x-input-error :messages="$errors->get('review_note')" />
                            <x-danger-button>Reject</x-danger-button>
                        </form>
                    @endif
                @endcan
            </div>
        </div>
    </div>
</x-app-layout>
