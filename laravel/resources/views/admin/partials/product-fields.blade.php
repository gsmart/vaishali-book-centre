{{-- Images and design types, shared by the design and catalogue forms. Needs $product and $designTypes. --}}
<fieldset>
    <legend class="block font-medium text-sm text-gray-700">Available formats</legend>
    <div class="mt-2 flex flex-wrap gap-x-5 gap-y-2">
        @php $chosen = array_map('intval', old('_token') ? old('design_types', []) : $product->designTypes->modelKeys()); @endphp
        @forelse ($designTypes as $type)
            <label class="flex items-center gap-2 text-sm text-gray-700">
                <input type="checkbox" name="design_types[]" value="{{ $type->id }}" class="rounded border-gray-300" @checked(in_array($type->id, $chosen, true))>
                {{ $type->name }}@unless ($type->is_active) (hidden)@endunless
            </label>
        @empty
            <p class="text-sm text-gray-500">No design types yet. The owner can add them under Design types.</p>
        @endforelse
    </div>
    <x-input-error :messages="$errors->get('design_types.*')" class="mt-2" />
</fieldset>

<div>
    <x-input-label for="preview_image" value="Main image" />
    @if ($product->preview_image)
        <img src="{{ $product->previewUrl() }}" alt="" class="mt-2 h-24 rounded">
    @endif
    <input id="preview_image" name="preview_image" type="file" accept="image/*" data-shrink class="mt-2 block text-sm">
    <x-input-error :messages="$errors->get('preview_image')" class="mt-2" />
</div>

<div>
    <x-input-label for="images" value="More images (up to 10 at a time)" />
    @if ($product->images->isNotEmpty())
        <div class="mt-2 flex flex-wrap gap-4">
            @foreach ($product->images as $image)
                <label class="text-sm text-gray-700">
                    <img src="{{ $image->url() }}" alt="" class="h-24 rounded">
                    <span class="mt-1 flex items-center gap-2"><input type="checkbox" name="remove_images[]" value="{{ $image->id }}" class="rounded border-gray-300"> Remove</span>
                </label>
            @endforeach
        </div>
    @endif
    <input id="images" name="images[]" type="file" accept="image/*" multiple data-shrink class="mt-2 block text-sm">
    <p class="mt-1 text-sm text-gray-500">Large photos are made smaller automatically before uploading.</p>
    <x-input-error :messages="collect($errors->get('images'))->merge(collect($errors->get('images.*'))->flatten())->all()" class="mt-2" />
</div>
