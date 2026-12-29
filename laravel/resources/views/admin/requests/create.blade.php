<x-app-layout>
    <x-slot name="header"><h2 class="font-semibold text-xl text-gray-800 leading-tight">Add design request</h2></x-slot>

    <div class="py-8">
        <form method="POST" action="{{ route('admin.requests.store') }}" enctype="multipart/form-data" class="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8">
            @csrf
            <div class="bg-white shadow-sm rounded-lg p-6 space-y-5">
                <p class="text-sm text-gray-600">For a customer on the phone, at the counter or at an exhibition.</p>
                <x-input-error :messages="$errors->all()" />
                <div class="grid sm:grid-cols-3 gap-4">
                    <div><x-input-label for="name" value="Customer name" /><x-text-input id="name" name="name" class="mt-1 block w-full" :value="old('name')" maxlength="120" required /></div>
                    <div><x-input-label for="phone" value="Phone" /><x-text-input id="phone" name="phone" type="tel" class="mt-1 block w-full" :value="old('phone')" maxlength="20" required /></div>
                    <div><x-input-label for="email" value="Email (optional)" /><x-text-input id="email" name="email" type="email" class="mt-1 block w-full" :value="old('email')" maxlength="190" /></div>
                </div>
                <div><x-input-label for="brief" value="What they want" /><textarea id="brief" name="brief" rows="5" maxlength="3000" required class="mt-1 block w-full border-gray-300 rounded-md shadow-sm">{{ old('brief') }}</textarea></div>
                <div class="grid sm:grid-cols-3 gap-4">
                    @foreach ([
                        ['category_id', 'Jewellery', $categories->pluck('name', 'id')],
                        ['style', 'Style', config('vbc.design_styles')],
                        ['designer', 'Wanted designer', $designers->mapWithKeys(fn ($designer) => [$designer->slug() => $designer->code()])],
                    ] as [$field, $label, $options])
                        <div>
                            <x-input-label :for="$field" :value="$label" />
                            <select id="{{ $field }}" name="{{ $field }}" class="mt-1 block w-full border-gray-300 rounded-md shadow-sm"><option value="">Not decided</option>@foreach ($options as $value => $name)<option value="{{ $value }}" @selected((string) $value === old($field))>{{ $name }}</option>@endforeach</select>
                        </div>
                    @endforeach
                    <div><x-input-label for="quantity" value="Number of designs" /><x-text-input id="quantity" name="quantity" type="number" min="1" class="mt-1 block w-full" :value="old('quantity', 1)" /></div>
                    <div><x-input-label for="budget" value="Budget (₹)" /><x-text-input id="budget" name="budget" type="number" min="1" class="mt-1 block w-full" :value="old('budget')" /></div>
                    <div><x-input-label for="needed_by" value="Needed by" /><x-text-input id="needed_by" name="needed_by" type="date" class="mt-1 block w-full" :value="old('needed_by')" /></div>
                </div>
                <div><x-input-label for="references" value="Photos or PDF (up to {{ App\Models\DesignRequest::MAX_REFERENCES }})" /><input id="references" name="references[]" type="file" multiple accept="image/jpeg,image/png,image/webp,application/pdf" data-shrink class="mt-1 block text-sm"></div>
                <label class="flex gap-2 text-sm"><input type="checkbox" name="is_test" value="1" class="mt-0.5 rounded border-gray-300" @checked(old('is_test'))> <span>This is only a test</span></label>
                <div class="flex items-center gap-4"><x-primary-button>Save</x-primary-button><a href="{{ route('admin.requests.index') }}" class="text-sm text-gray-600 hover:underline">Cancel</a></div>
            </div>
        </form>
    </div>
</x-app-layout>
