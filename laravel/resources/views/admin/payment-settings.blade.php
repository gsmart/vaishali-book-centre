<x-app-layout>
    <x-slot name="header"><h2 class="font-semibold text-xl text-gray-800 leading-tight">Payments</h2></x-slot>

    <div class="py-8">
        <form method="POST" action="{{ route('admin.payment-settings.update') }}" class="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8">
            @csrf @method('PUT')
            <div class="bg-white shadow-sm rounded-lg p-6 space-y-5">
                <x-input-error :messages="$errors->all()" />
                <fieldset class="space-y-3">
                    <legend class="text-sm font-medium text-gray-700">How customers pay for new orders</legend>
                    @foreach (App\Enums\PaymentDriver::cases() as $option)
                        <label class="flex gap-3 text-sm"><input type="radio" name="driver" value="{{ $option->value }}" class="mt-1 border-gray-300" @checked(old('driver', $driver->value) === $option->value)> <span><span class="font-medium">{{ $option->label() }}</span><br><span class="text-gray-600">{{ $option->description() }}</span></span></label>
                    @endforeach
                </fieldset>
                <div>
                    <x-input-label for="instructions" value="How to pay (the customer reads this on the order)" />
                    <textarea id="instructions" name="instructions" rows="6" maxlength="2000" class="mt-1 block w-full border-gray-300 rounded-md shadow-sm">{{ old('instructions', $instructions) }}</textarea>
                    <p class="mt-1 text-sm text-gray-500">For example your UPI ID or bank details, and who to call.</p>
                </div>
                <p class="text-sm text-gray-600">To stop taking orders, switch off "Online orders" under <a class="text-indigo-600 underline" href="{{ route('admin.features.edit') }}">Features</a>.</p>
                <x-primary-button>Save</x-primary-button>
            </div>
        </form>
    </div>
</x-app-layout>
