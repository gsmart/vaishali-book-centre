<x-app-layout>
    <x-slot name="header"><h2 class="font-semibold text-xl text-gray-800 leading-tight">Quote defaults</h2></x-slot>

    <div class="py-8">
        <form method="POST" action="{{ route('admin.quote-defaults.update') }}" class="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8">
            @csrf @method('PUT')
            <div class="bg-white shadow-sm rounded-lg p-6 space-y-5">
                <p class="text-sm text-gray-600">Every new quote starts with these values. You can still change them in each quote.</p>
                <x-input-error :messages="$errors->all()" />
                <div class="grid sm:grid-cols-2 gap-4">
                    @foreach (['advance_percent' => ['Advance (%)', 0, 100], 'commission_percent' => ['VBC commission (%)', 0, 100], 'days' => ['Days to make the design', 1, 365], 'revisions' => ['Rounds of changes included', 0, 20], 'valid_days' => ['Quote valid for (days)', 1, 90]] as $field => [$label, $min, $max])
                        <div><x-input-label :for="$field" :value="$label" /><x-text-input :id="$field" :name="$field" type="number" :min="$min" :max="$max" required class="mt-1 block w-full" :value="old($field, $defaults[$field])" /></div>
                    @endforeach
                </div>
                <div>
                    <x-input-label for="terms" value="Terms the customer accepts" />
                    <textarea id="terms" name="terms" rows="6" maxlength="3000" class="mt-1 block w-full border-gray-300 rounded-md shadow-sm">{{ old('terms', $defaults['terms']) }}</textarea>
                    <p class="mt-1 text-sm text-gray-500">For example cancellation, refunds, and extra charges for more changes.</p>
                </div>
                <x-primary-button>Save</x-primary-button>
            </div>
        </form>
    </div>
</x-app-layout>
