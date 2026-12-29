<x-app-layout>
    <x-slot name="header"><h2 class="font-semibold text-xl text-gray-800 leading-tight">{{ $title->exists ? $title->title : 'Add digital catalogue' }}</h2></x-slot>

    <div class="py-8">
        <div class="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">
            @if (App\Support\PrivateFiles::mayBeLost())<p class="rounded-md bg-red-50 p-4 text-sm text-red-800">Do not add titles here yet: no private storage is connected, so the pages would be lost at the next update of the site.</p>@endif
            @if ($title->pages_total)
                <div class="bg-white shadow-sm rounded-lg p-6">
                    @if ($title->pages_ready < $title->pages_total)
                        <div data-prepare="{{ route('admin.digital-titles.prepare', $title) }}">
                            <p class="text-sm text-gray-700" role="status"><span data-prepare-text>Preparing the pages: {{ $title->pages_ready }} of {{ $title->pages_total }}</span></p>
                            <progress class="mt-2 w-full" value="{{ $title->pages_ready }}" max="{{ $title->pages_total }}"></progress>
                            <p class="mt-1 text-sm text-gray-500">Keep this page open until it is finished. If you leave, it continues when you come back.</p>
                        </div>
                    @else
                        <div class="flex items-center gap-4">
                            <img src="{{ $title->coverUrl() }}" alt="" class="h-28 rounded shadow">
                            <div class="text-sm text-gray-700">
                                <p>{{ $title->pages_total }} pages are ready. {{ $title->missing() ? 'Still missing: '.implode(', ', $title->missing()).'.' : ($title->is_active ? 'This title is on the site.' : 'This title is hidden.') }}</p>
                                @if (App\Enums\Feature::DigitalLibrary->isOpen())<p class="mt-2"><a class="text-indigo-600 underline" href="{{ route('digital.read', $title) }}">Read all pages</a></p>@endif
                            </div>
                        </div>
                    @endif
                </div>
            @endif

            <form method="POST" action="{{ $title->exists ? route('admin.digital-titles.update', $title) : route('admin.digital-titles.store') }}" enctype="multipart/form-data" class="bg-white shadow-sm rounded-lg p-6 space-y-5">
                @csrf @if ($title->exists) @method('PUT') @endif
                <x-input-error :messages="$errors->all()" />
                <div class="grid sm:grid-cols-2 gap-4">
                    <div><x-input-label for="title" value="Title" /><x-text-input id="title" name="title" class="mt-1 block w-full" :value="old('title', $title->title)" maxlength="150" required /></div>
                    <div><x-input-label for="edition" value="Edition (optional)" /><x-text-input id="edition" name="edition" class="mt-1 block w-full" :value="old('edition', $title->edition)" maxlength="80" placeholder="For example Volume 2, 2026" /></div>
                    @foreach ([['category_id', 'Collection', $collections->mapWithKeys(fn ($category) => [$category->id => $category->fullName()])], ['catalogue_id', 'Printed catalogue (optional)', $catalogues->mapWithKeys(fn ($catalogue) => [$catalogue->id => "{$catalogue->title} ({$catalogue->code})"])]] as [$field, $label, $options])
                        <div>
                            <x-input-label :for="$field" :value="$label" />
                            <select id="{{ $field }}" name="{{ $field }}" class="mt-1 block w-full border-gray-300 rounded-md shadow-sm"><option value="">None</option>@foreach ($options as $value => $name)<option value="{{ $value }}" @selected((string) $value === (string) old($field, $title->$field))>{{ $name }}</option>@endforeach</select>
                        </div>
                    @endforeach
                </div>
                <div><x-input-label for="description" value="Description" /><textarea id="description" name="description" rows="4" maxlength="5000" class="mt-1 block w-full border-gray-300 rounded-md shadow-sm">{{ old('description', $title->description) }}</textarea></div>
                <div>
                    <x-input-label for="pdf" :value="$title->pdf_name ? 'Replace the PDF' : 'PDF'" />
                    @if ($title->pdf_name)<p class="mt-1 text-sm text-gray-600">Now: {{ $title->pdf_name }}</p>@endif
                    <input id="pdf" name="pdf" type="file" accept="application/pdf" class="mt-1 block text-sm">
                    <p class="mt-1 text-sm text-gray-500">Up to {{ round(App\Support\PrivateFiles::maxKilobytes() / 1024) }} MB and {{ config('vbc.reader.max_pages') }} pages. Nobody can download it.@if ($title->pdf_name) A new PDF takes the title off the site until its pages are ready.@endif</p>
                </div>
                <div class="grid sm:grid-cols-3 gap-4">
                    <div><x-input-label for="price" value="Price (₹)" /><x-text-input id="price" name="price" type="number" min="0" step="0.01" class="mt-1 block w-full" :value="old('price', $title->price_paise ? $title->price_paise / 100 : '')" /></div>
                    <div><x-input-label for="months" value="Months of reading" /><x-text-input id="months" name="months" type="number" min="1" max="120" required class="mt-1 block w-full" :value="old('months', $title->months)" /></div>
                    <div><x-input-label for="preview_pages" value="Preview pages" /><x-text-input id="preview_pages" name="preview_pages" class="mt-1 block w-full" :value="old('preview_pages', $title->preview_pages)" placeholder="1-4, 9" /></div>
                </div>
                <p class="text-sm text-gray-500">Anyone can read the preview pages.</p>
                <label class="flex gap-2 text-sm"><input type="checkbox" name="is_free" value="1" class="mt-0.5 rounded border-gray-300" @checked(old('_token') ? old('is_free') : $title->is_free)> <span>Free to read in the Archive</span></label>
                <fieldset class="rounded-md border border-gray-200 p-4 space-y-3">
                    <legend class="px-1 text-sm font-medium text-gray-700">Digital rights</legend>
                    <label class="flex gap-2 text-sm"><input type="checkbox" name="rights_cleared" value="1" class="mt-0.5 rounded border-gray-300" @checked(old('_token') ? old('rights_cleared') : $title->rights_cleared_at)> <span>VBC may show this catalogue online. Without this it stays hidden.</span></label>
                    <div><x-input-label for="rights_note" value="Who gave the permission, and when" /><x-text-input id="rights_note" name="rights_note" class="mt-1 block w-full" :value="old('rights_note', $title->rights_note)" maxlength="500" /></div>
                </fieldset>
                <label class="flex gap-2 text-sm"><input type="checkbox" name="is_active" value="1" class="mt-0.5 rounded border-gray-300" @checked(old('_token') ? old('is_active') : $title->is_active)> <span>Show on the site when everything is ready</span></label>
                <div class="flex items-center gap-4"><x-primary-button>Save</x-primary-button><a href="{{ route('admin.digital-titles.index') }}" class="text-sm text-gray-600 hover:underline">Back to the list</a></div>
            </form>

            @if ($title->exists)
                @can('delete', $title)
                    <form method="POST" action="{{ route('admin.digital-titles.destroy', $title) }}" onsubmit="return confirm('Delete this title and its PDF for good?')">@csrf @method('DELETE')<button class="text-sm text-red-600 hover:underline">Delete this title</button></form>
                @else
                    <p class="text-sm text-gray-500">Customers ordered this title, so it cannot be deleted. You can hide it.</p>
                @endcan
            @endif
        </div>
    </div>
</x-app-layout>
