<x-app-layout>
    <x-slot name="header"><h2 class="font-semibold text-xl text-gray-800 leading-tight">Add order</h2></x-slot>

    <div class="py-8">
        <form method="POST" action="{{ route('admin.orders.store') }}" class="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8">
            @csrf
            <div class="bg-white shadow-sm rounded-lg p-6 space-y-5">
                <p class="text-sm text-gray-600">For a customer who paid you directly, or to give access for free. The access opens when you save.</p>
                <x-input-error :messages="$errors->all()" />
                <div><x-input-label for="email" value="Email of the customer's account" /><x-text-input id="email" name="email" type="email" class="mt-1 block w-full" :value="old('email', request('email'))" required /></div>
                <div>
                    <x-input-label for="item" value="What they get" />
                    <select id="item" name="item" required class="mt-1 block w-full border-gray-300 rounded-md shadow-sm">
                        <option value="">Choose</option>
                        <optgroup label="Plans">@foreach ($plans as $plan)<option value="plan-{{ $plan->id }}" @selected(old('item') === "plan-{$plan->id}")>{{ $plan->saleName() }}: {{ App\Support\Money::format($plan->price_paise) }} for {{ $plan->months }} months</option>@endforeach</optgroup>
                        <optgroup label="Digital catalogues">@foreach ($titles as $title)<option value="title-{{ $title->id }}" @selected(old('item') === "title-{$title->id}")>{{ $title->saleName() }}: {{ App\Support\Money::format($title->price_paise) }} for {{ $title->months }} months</option>@endforeach</optgroup>
                    </select>
                </div>
                <div class="grid sm:grid-cols-2 gap-4">
                    <div><x-input-label for="months" value="Months" /><x-text-input id="months" name="months" type="number" min="1" max="120" required class="mt-1 block w-full" :value="old('months', 12)" /></div>
                    <div><x-input-label for="amount" value="Amount paid (₹), 0 if free" /><x-text-input id="amount" name="amount" type="number" min="0" step="0.01" required class="mt-1 block w-full" :value="old('amount')" /></div>
                    @include('admin.orders.payment-fields')
                </div>
                <div><x-input-label for="note" value="Note (needed when it is free)" /><x-text-input id="note" name="note" class="mt-1 block w-full" :value="old('note')" maxlength="500" /></div>
                <label class="flex gap-2 text-sm"><input type="checkbox" name="is_test" value="1" class="mt-0.5 rounded border-gray-300" @checked(old('is_test'))> <span>This is only a test</span></label>
                <div class="flex items-center gap-4"><x-primary-button>Save and open access</x-primary-button><a href="{{ route('admin.orders.index') }}" class="text-sm text-gray-600 hover:underline">Cancel</a></div>
            </div>
        </form>
    </div>
</x-app-layout>
