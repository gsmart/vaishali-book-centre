<x-app-layout>
    <x-slot name="header"><h2 class="font-semibold text-xl text-gray-800 leading-tight">Features</h2></x-slot>

    <div class="py-8">
        <form method="POST" action="{{ route('admin.features.update') }}" class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">
            @csrf @method('PUT')
            <x-input-error :messages="$errors->all()" />

            <ul class="bg-white shadow-sm rounded-lg divide-y divide-gray-100">
                @foreach ($features as $feature)
                    <li class="flex flex-wrap items-center justify-between gap-3 px-5 py-4">
                        <div class="min-w-0 flex-1 basis-64">
                            <label for="feature-{{ $feature->value }}" class="font-medium text-gray-900">{{ $feature->label() }}</label>
                            <p class="text-sm text-gray-600">{{ $feature->description() }}</p>
                            @if ($feature->isForcedOff())<p class="text-sm text-red-700">Forced off on the server (FEATURES_OFF).</p>@endif
                            @if (in_array($feature, [App\Enums\Feature::DesignStudio, App\Enums\Feature::DigitalLibrary], true) && App\Support\PrivateFiles::mayBeLost())<p class="text-sm text-red-700">Do not switch this on yet: no private storage is connected, so customer files would be lost at the next update of the site.</p>@endif
                            @if ($feature === App\Enums\Feature::Email && ! $emailIsSetUp)<p class="text-sm text-amber-800">No mail account is connected yet, so emails wait in the <a class="underline" href="{{ route('admin.outbox.index') }}">Outbox</a>.</p>@endif
                        </div>
                        <select id="feature-{{ $feature->value }}" name="features[{{ $feature->value }}]" class="w-44 border-gray-300 rounded-md shadow-sm text-sm disabled:bg-gray-100" @disabled($feature->isForcedOff())>
                            @foreach ($feature->modes() as $mode)
                                <option value="{{ $mode->value }}" @selected(old("features.{$feature->value}", $feature->mode()->value) === $mode->value)>{{ $mode->label() }}</option>
                            @endforeach
                        </select>
                    </li>
                @endforeach
            </ul>

            <div class="bg-white shadow-sm rounded-lg p-5">
                <x-input-label for="enquiry_email" value="Email new enquiries to" />
                <x-text-input id="enquiry_email" name="enquiry_email" type="email" class="mt-1 block w-full sm:w-96" :value="old('enquiry_email', $enquiryEmail)" />
                <p class="mt-1 text-sm text-gray-600">Leave empty to only see them under Enquiries.</p>
            </div>

            <x-primary-button>Save</x-primary-button>
        </form>
    </div>
</x-app-layout>
