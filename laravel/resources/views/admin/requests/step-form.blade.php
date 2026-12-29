{{-- One button of a design request. $step, $label, $note: placeholder of the reason or null, $required, $quiet --}}
<form method="POST" action="{{ route('admin.requests.step', [$request, $step]) }}" class="space-y-2">
    @csrf
    @if ($note ?? null)
        <x-text-input name="note" :id="'note-'.$step->value" class="block w-full text-sm" maxlength="1000" :placeholder="$note" :aria-label="$note" :required="$required ?? false" />
    @endif
    @if ($quiet ?? false)<x-secondary-button type="submit">{{ $label }}</x-secondary-button>@else<x-primary-button>{{ $label }}</x-primary-button>@endif
</form>
