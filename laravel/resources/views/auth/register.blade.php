<x-guest-layout>
    @php $isDesigner = $area === App\Enums\LoginArea::Designer; @endphp
    <h1 class="text-lg font-semibold text-gray-800">{{ $isDesigner ? 'Register as a designer' : 'Create a customer account' }}</h1>
    <p class="mt-1 mb-4 text-sm text-gray-600">{{ $isDesigner ? 'After this you fill in your profile, and VBC checks it before it is shown.' : 'For jewellers and other customers.' }}</p>

    <form method="POST" action="{{ route('register') }}">
        @csrf
        <input type="hidden" name="role" value="{{ $area->registers()->value }}">
        <x-input-error :messages="$errors->get('role')" class="mb-2" />

        <!-- Name -->
        <div>
            <x-input-label for="name" :value="__('Name')" />
            <x-text-input id="name" class="block mt-1 w-full" type="text" name="name" :value="old('name')" required autofocus autocomplete="name" />
            <x-input-error :messages="$errors->get('name')" class="mt-2" />
        </div>

        <!-- Email Address -->
        <div class="mt-4">
            <x-input-label for="email" :value="__('Email')" />
            <x-text-input id="email" class="block mt-1 w-full" type="email" name="email" :value="old('email')" required autocomplete="username" />
            <x-input-error :messages="$errors->get('email')" class="mt-2" />
        </div>

        <!-- Password -->
        <div class="mt-4">
            <x-input-label for="password" :value="__('Password')" />

            <x-text-input id="password" class="block mt-1 w-full"
                            type="password"
                            name="password"
                            required autocomplete="new-password" />

            <x-input-error :messages="$errors->get('password')" class="mt-2" />
        </div>

        <!-- Confirm Password -->
        <div class="mt-4">
            <x-input-label for="password_confirmation" :value="__('Confirm Password')" />

            <x-text-input id="password_confirmation" class="block mt-1 w-full"
                            type="password"
                            name="password_confirmation" required autocomplete="new-password" />

            <x-input-error :messages="$errors->get('password_confirmation')" class="mt-2" />
        </div>

        <div class="flex items-center justify-end mt-4">
            <a class="underline text-sm text-gray-600 hover:text-gray-900 rounded-md focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500" href="{{ route($area->routeName()) }}">
                {{ __('Already registered?') }}
            </a>

            <x-primary-button class="ms-4">
                {{ __('Register') }}
            </x-primary-button>
        </div>
    </form>

    <p class="mt-6 pt-4 border-t border-gray-200 text-sm text-gray-600 text-center">
        @if ($isDesigner)
            Want to buy from VBC? <a class="underline hover:text-gray-900 inline-block py-1" href="{{ route('register') }}">Create a customer account</a>
        @else
            Are you a designer? <a class="underline hover:text-gray-900 inline-block py-1" href="{{ route('designer.register') }}">Register as a designer</a>
        @endif
    </p>
</x-guest-layout>
