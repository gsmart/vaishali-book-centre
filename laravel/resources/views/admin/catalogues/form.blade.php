<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">{{ $catalogue->exists ? 'Edit catalogue' : 'Add catalogue' }}</h2>
    </x-slot>

    <div class="py-8">
        <div class="max-w-3xl mx-auto sm:px-6 lg:px-8">
            <form method="POST" enctype="multipart/form-data" action="{{ $catalogue->exists ? route('admin.catalogues.update', $catalogue) : route('admin.catalogues.store') }}" class="bg-white shadow-sm sm:rounded-lg p-6 space-y-5">
                @csrf
                @if ($catalogue->exists) @method('PUT') @endif

                <div class="grid sm:grid-cols-2 gap-4">
                    <div>
                        <x-input-label for="title" value="Title" />
                        <x-text-input id="title" name="title" class="mt-1 block w-full" :value="old('title', $catalogue->title)" required />
                        <x-input-error :messages="$errors->get('title')" class="mt-2" />
                    </div>
                    <div>
                        <x-input-label for="code" value="Code (leave empty to generate)" />
                        <x-text-input id="code" name="code" class="mt-1 block w-full" :value="old('code', $catalogue->code)" />
                        <x-input-error :messages="$errors->get('code')" class="mt-2" />
                    </div>
                </div>

                <div class="grid sm:grid-cols-2 gap-4">
                    <div>
                        <x-input-label for="price" value="Price (₹, leave empty to hide)" />
                        <x-text-input id="price" name="price" type="number" step="0.01" min="0" class="mt-1 block w-full" :value="old('price', $catalogue->price_paise ? $catalogue->priceInRupees() : '')" />
                        <x-input-error :messages="$errors->get('price')" class="mt-2" />
                    </div>
                    <div>
                        <x-input-label for="sold_count" value="Number sold (best sellers show first)" />
                        <x-text-input id="sold_count" name="sold_count" type="number" min="0" class="mt-1 block w-full" :value="old('sold_count', $catalogue->sold_count)" />
                        <x-input-error :messages="$errors->get('sold_count')" class="mt-2" />
                    </div>
                </div>

                <div>
                    <x-input-label for="description" value="Description" />
                    <textarea id="description" name="description" rows="4" class="mt-1 block w-full border-gray-300 rounded-md shadow-sm">{{ old('description', $catalogue->description) }}</textarea>
                    <x-input-error :messages="$errors->get('description')" class="mt-2" />
                </div>

                <div>
                    <x-input-label for="specifications" value="Additional information (one per line, e.g. Pages: 120)" />
                    <textarea id="specifications" name="specifications" rows="4" class="mt-1 block w-full border-gray-300 rounded-md shadow-sm">{{ old('specifications', $catalogue->specifications) }}</textarea>
                    <x-input-error :messages="$errors->get('specifications')" class="mt-2" />
                </div>

                @include('admin.partials.product-fields', ['product' => $catalogue])

                <div class="flex flex-wrap gap-6">
                    <label class="flex items-center gap-2">
                        <input type="hidden" name="is_active" value="0">
                        <input type="checkbox" name="is_active" value="1" class="rounded border-gray-300" @checked(old('is_active', $catalogue->is_active))>
                        <span class="text-sm text-gray-700">Show on the site</span>
                    </label>
                    <label class="flex items-center gap-2">
                        <input type="hidden" name="is_featured" value="0">
                        <input type="checkbox" name="is_featured" value="1" class="rounded border-gray-300" @checked(old('is_featured', $catalogue->is_featured))>
                        <span class="text-sm text-gray-700">Featured (always first)</span>
                    </label>
                </div>

                <div class="flex items-center justify-end gap-3">
                    <a href="{{ route('admin.catalogues.index') }}" class="text-sm text-gray-600 hover:underline">Cancel</a>
                    <x-primary-button>Save</x-primary-button>
                </div>
            </form>
        </div>
    </div>
</x-app-layout>
