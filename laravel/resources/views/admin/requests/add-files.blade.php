{{-- Upload form for the designer and the team. $kind, $label, $hint --}}
@php $isConcept = $kind === App\Enums\RequestFileKind::Concept; @endphp
<form method="POST" action="{{ route('admin.requests.files.store', $request) }}" enctype="multipart/form-data" class="space-y-2">
    @csrf<input type="hidden" name="kind" value="{{ $kind->value }}">
    <x-input-label :for="'files-'.$kind->value" :value="$label" />
    <input id="files-{{ $kind->value }}" name="files[]" type="file" multiple @if ($isConcept) accept="image/jpeg,image/png,image/webp" data-shrink required @endif class="block w-full text-sm">
    @unless ($isConcept)
        <x-text-input name="url" type="url" class="block w-full text-sm" maxlength="1000" placeholder="or paste a link, e.g. Google Drive" aria-label="Link to the files" :value="old('url')" />
    @endunless
    <p class="text-gray-500">{{ $hint }}</p>
    @if (old('kind') === $kind->value)<x-input-error :messages="[...$errors->get('files'), ...collect($errors->get('files.*'))->flatten(), ...$errors->get('url'), ...$errors->get('kind')]" />@endif
    <x-secondary-button type="submit">Upload</x-secondary-button>
</form>
