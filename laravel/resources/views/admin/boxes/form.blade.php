<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">{{ $box->exists ? 'Edit box' : 'Add box' }}</h2>
    </x-slot>

    <div class="py-8">
        <div class="max-w-3xl mx-auto sm:px-6 lg:px-8">
            <form method="POST" enctype="multipart/form-data" action="{{ $box->exists ? route('admin.boxes.update', $box) : route('admin.boxes.store') }}" class="bg-white shadow-sm sm:rounded-lg p-6 space-y-5">
                @csrf
                @if ($box->exists) @method('PUT') @endif

                <div class="grid sm:grid-cols-2 gap-4">
                    <div>
                        <x-input-label for="name" value="Name" />
                        <x-text-input id="name" name="name" class="mt-1 block w-full" :value="old('name', $box->name)" required />
                        <x-input-error :messages="$errors->get('name')" class="mt-2" />
                    </div>
                    <div>
                        <x-input-label for="code" value="Product code (leave empty to generate)" />
                        <x-text-input id="code" name="code" class="mt-1 block w-full" :value="old('code', $box->code)" />
                        <x-input-error :messages="$errors->get('code')" class="mt-2" />
                    </div>
                </div>

                <div class="grid sm:grid-cols-2 gap-4">
                    <div>
                        <x-input-label for="category_id" value="Category" />
                        <select id="category_id" name="category_id" class="mt-1 block w-full border-gray-300 rounded-md shadow-sm" required>
                            <option value="">Choose…</option>
                            @foreach ($categories as $category)
                                <option value="{{ $category->id }}" @selected((string) old('category_id', $box->category_id) === (string) $category->id)>{{ $category->fullName() }}</option>
                            @endforeach
                        </select>
                        <x-input-error :messages="$errors->get('category_id')" class="mt-2" />
                    </div>
                    <div>
                        <x-input-label for="material" value="Material" />
                        <x-text-input id="material" name="material" class="mt-1 block w-full" :value="old('material', $box->material)" />
                        <x-input-error :messages="$errors->get('material')" class="mt-2" />
                    </div>
                </div>

                <div class="grid sm:grid-cols-2 gap-4">
                    <div>
                        <x-input-label for="sizes" value="Sizes (comma separated)" />
                        <x-text-input id="sizes" name="sizes" class="mt-1 block w-full" :value="old('sizes', $box->sizes)" />
                        <x-input-error :messages="$errors->get('sizes')" class="mt-2" />
                    </div>
                    <div>
                        <x-input-label for="colours" value="Colours (comma separated)" />
                        <x-text-input id="colours" name="colours" class="mt-1 block w-full" :value="old('colours', $box->colours)" />
                        <x-input-error :messages="$errors->get('colours')" class="mt-2" />
                    </div>
                </div>

                <div>
                    <x-input-label for="description" value="Description" />
                    <textarea id="description" name="description" rows="4" class="mt-1 block w-full border-gray-300 rounded-md shadow-sm">{{ old('description', $box->description) }}</textarea>
                    <x-input-error :messages="$errors->get('description')" class="mt-2" />
                </div>

                <div>
                    <x-input-label for="specifications" value="Specifications (one per line)" />
                    <textarea id="specifications" name="specifications" rows="3" class="mt-1 block w-full border-gray-300 rounded-md shadow-sm">{{ old('specifications', $box->specifications) }}</textarea>
                    <x-input-error :messages="$errors->get('specifications')" class="mt-2" />
                </div>

                <div>
                    <x-input-label for="image" value="Image (max 4 MB)" />
                    @if ($box->image)
                        <img src="{{ Storage::disk(config('filesystems.uploads'))->url($box->image) }}" alt="" class="mt-2 h-24 rounded">
                    @endif
                    <input id="image" name="image" type="file" data-shrink accept="image/*" class="mt-2 block text-sm">
                    <x-input-error :messages="$errors->get('image')" class="mt-2" />
                </div>

                <div class="flex gap-6">
                    <label class="flex items-center gap-2">
                        <input type="hidden" name="is_active" value="0">
                        <input type="checkbox" name="is_active" value="1" class="rounded border-gray-300" @checked(old('is_active', $box->is_active))>
                        <span class="text-sm text-gray-700">Show on the site</span>
                    </label>
                    <label class="flex items-center gap-2">
                        <input type="hidden" name="is_featured" value="0">
                        <input type="checkbox" name="is_featured" value="1" class="rounded border-gray-300" @checked(old('is_featured', $box->is_featured))>
                        <span class="text-sm text-gray-700">Featured</span>
                    </label>
                </div>

                <div class="flex items-center justify-end gap-3">
                    <a href="{{ route('admin.boxes.index') }}" class="text-sm text-gray-600 hover:underline">Cancel</a>
                    <x-primary-button>Save</x-primary-button>
                </div>
            </form>
        </div>
    </div>
</x-app-layout>
