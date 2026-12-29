@php $isAdmin = auth()->user()->hasPermission(App\Enums\Permission::Designs); @endphp
<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">{{ $design->exists ? 'Edit design' : 'Add design' }}</h2>
    </x-slot>

    <div class="py-8">
        <div class="max-w-3xl mx-auto sm:px-6 lg:px-8">
            @if ($design->exists && $design->review_note && $design->status === App\Enums\DesignStatus::Rejected)
                <div class="mb-4 rounded-md bg-red-50 border border-red-200 px-4 py-3 text-sm text-red-800">
                    <strong>Review note:</strong> {{ $design->review_note }}
                </div>
            @endif

            <form method="POST" enctype="multipart/form-data" action="{{ $design->exists ? route('admin.designs.update', $design) : route('admin.designs.store') }}" class="bg-white shadow-sm sm:rounded-lg p-6 space-y-5">
                @csrf
                @if ($design->exists) @method('PUT') @endif

                <div class="grid sm:grid-cols-2 gap-4">
                    <div>
                        <x-input-label for="title" value="Title" />
                        <x-text-input id="title" name="title" class="mt-1 block w-full" :value="old('title', $design->title)" required />
                        <x-input-error :messages="$errors->get('title')" class="mt-2" />
                    </div>
                    <div>
                        <x-input-label for="code" value="Design ID (leave empty to generate)" />
                        <x-text-input id="code" name="code" class="mt-1 block w-full" :value="old('code', $design->code)" />
                        <x-input-error :messages="$errors->get('code')" class="mt-2" />
                    </div>
                </div>

                <div class="grid sm:grid-cols-2 gap-4">
                    <div>
                        <x-input-label for="category_id" value="Category" />
                        <select id="category_id" name="category_id" class="mt-1 block w-full border-gray-300 rounded-md shadow-sm" required>
                            <option value="">Choose…</option>
                            @foreach ($categories as $category)
                                <option value="{{ $category->id }}" @selected((string) old('category_id', $design->category_id) === (string) $category->id)>{{ $category->fullName() }}</option>
                            @endforeach
                        </select>
                        <x-input-error :messages="$errors->get('category_id')" class="mt-2" />
                    </div>
                    <div>
                        <x-input-label for="price" value="{{ $isAdmin ? 'Price (₹)' : 'Proposed price (₹)' }}" />
                        <x-text-input id="price" name="price" type="number" step="0.01" min="0" class="mt-1 block w-full" :value="old('price', $design->exists ? $design->priceInRupees() : '')" required />
                        <x-input-error :messages="$errors->get('price')" class="mt-2" />
                    </div>
                </div>

                <div>
                    <x-input-label for="description" value="Description" />
                    <textarea id="description" name="description" rows="4" class="mt-1 block w-full border-gray-300 rounded-md shadow-sm">{{ old('description', $design->description) }}</textarea>
                    <x-input-error :messages="$errors->get('description')" class="mt-2" />
                </div>

                <div>
                    <x-input-label for="specifications" value="Specifications (one per line, e.g. Metal: 22K gold)" />
                    <textarea id="specifications" name="specifications" rows="4" class="mt-1 block w-full border-gray-300 rounded-md shadow-sm">{{ old('specifications', $design->specifications) }}</textarea>
                    <x-input-error :messages="$errors->get('specifications')" class="mt-2" />
                </div>

                @include('admin.partials.product-fields', ['product' => $design])
                <div class="grid sm:grid-cols-2 gap-4">
                    <div>
                        <x-input-label for="licence" value="Rights for the buyer" />
                        <select id="licence" name="licence" class="mt-1 block w-full border-gray-300 rounded-md shadow-sm">
                            <option value="">Not decided</option>
                            @foreach (App\Enums\LicenceType::cases() as $licence)<option value="{{ $licence->value }}" @selected(old('licence', $design->licence?->value) === $licence->value)>{{ $licence->label() }}</option>@endforeach
                        </select>
                        <x-input-error :messages="$errors->get('licence')" class="mt-2" />
                    </div>
                    <label class="flex items-center gap-2 sm:mt-7">
                        <input type="hidden" name="is_members_only" value="0">
                        <input type="checkbox" name="is_members_only" value="1" class="rounded border-gray-300" @checked(old('is_members_only', $design->is_members_only))>
                        <span class="text-sm text-gray-700">Show only to Design Vault members</span>
                    </label>
                </div>
                {{-- TODO(downloads): original file upload to a private disk. --}}

                @if ($isAdmin)
                    <div class="grid sm:grid-cols-2 gap-4">
                        <div>
                            <x-input-label for="status" value="Status" />
                            <select id="status" name="status" class="mt-1 block w-full border-gray-300 rounded-md shadow-sm">
                                @foreach (App\Enums\DesignStatus::cases() as $option)
                                    <option value="{{ $option->value }}" @selected(old('status', $design->exists ? $design->status->value : 'approved') === $option->value)>{{ $option->label() }}</option>
                                @endforeach
                            </select>
                            <x-input-error :messages="$errors->get('status')" class="mt-2" />
                        </div>
                        <div>
                            <x-input-label for="sold_count" value="Number sold (best sellers show first)" />
                            <x-text-input id="sold_count" name="sold_count" type="number" min="0" class="mt-1 block w-full" :value="old('sold_count', $design->sold_count)" />
                            <x-input-error :messages="$errors->get('sold_count')" class="mt-2" />
                        </div>
                        <label class="flex items-center gap-2">
                            <input type="hidden" name="is_featured" value="0">
                            <input type="checkbox" name="is_featured" value="1" class="rounded border-gray-300" @checked(old('is_featured', $design->is_featured))>
                            <span class="text-sm text-gray-700">Featured</span>
                        </label>
                    </div>
                @else
                    <p class="text-sm text-gray-500">Saved designs stay as drafts until you submit them for review.</p>
                @endif

                <div class="flex items-center justify-end gap-3">
                    <a href="{{ $design->exists ? route('admin.designs.show', $design) : route('admin.designs.index') }}" class="text-sm text-gray-600 hover:underline">Cancel</a>
                    <x-primary-button>Save</x-primary-button>
                </div>
            </form>
        </div>
    </div>
</x-app-layout>
