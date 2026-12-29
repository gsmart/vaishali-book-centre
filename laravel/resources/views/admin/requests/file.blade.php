{{-- One file in a list. $file, $name --}}
<div class="flex items-center justify-between gap-3 py-2">
    <a href="{{ route('admin.requests.files.show', [$request, $file]) }}" target="_blank" rel="noopener noreferrer" class="min-w-0 truncate text-indigo-600 hover:underline">{{ $name }}</a>
    <span class="flex shrink-0 items-center gap-3 text-gray-500">
        @if ($file->size){{ Number::fileSize($file->size) }}@endif
        @if ($file->customer_at && $file->kind !== App\Enums\RequestFileKind::Reference)
            <span class="text-green-700">Shown to customer</span>
        @elseif ($file->kind !== App\Enums\RequestFileKind::Reference && (auth()->user()->can('manage', $request) || $file->uploaded_by === auth()->id()))
            <form method="POST" action="{{ route('admin.requests.files.destroy', [$request, $file]) }}" onsubmit="return confirm('Remove this file?')">@csrf @method('DELETE')<button class="text-red-600 hover:underline">Remove</button></form>
        @endif
    </span>
</div>
