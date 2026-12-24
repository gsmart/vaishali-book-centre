<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">Enquiry from {{ $enquiry->name }}</h2>
    </x-slot>

    <div class="py-8">
        <div class="max-w-3xl mx-auto sm:px-6 lg:px-8 bg-white shadow-sm sm:rounded-lg p-6 space-y-5 text-sm">
            <dl class="grid grid-cols-2 gap-4">
                <div><dt class="text-gray-500">Received</dt><dd>{{ $enquiry->created_at->format('d M Y, H:i') }}</dd></div>
                <div><dt class="text-gray-500">Status</dt><dd>@include('admin.partials.status-badge', ['status' => $enquiry->status])</dd></div>
                <div><dt class="text-gray-500">Phone</dt><dd><a href="tel:{{ $enquiry->phone }}" class="text-indigo-600">{{ $enquiry->phone }}</a></dd></div>
                <div><dt class="text-gray-500">Email</dt><dd>{{ $enquiry->email ?: '—' }}</dd></div>
                <div><dt class="text-gray-500">Box</dt><dd>{{ $enquiry->box?->name ?? ($enquiry->box_code ? 'Deleted box' : 'Contact form') }} @if ($enquiry->box_code)({{ $enquiry->box_code }})@endif</dd></div>
                <div><dt class="text-gray-500">Quantity</dt><dd>{{ $enquiry->quantity ?: '—' }}</dd></div>
            </dl>
            @if ($enquiry->message)
                <div><h3 class="text-gray-500">Message</h3><p class="mt-1 whitespace-pre-line">{{ $enquiry->message }}</p></div>
            @endif

            <div class="flex flex-wrap items-center justify-between gap-3 border-t pt-4">
                <form method="POST" action="{{ route('admin.enquiries.update', $enquiry) }}" class="flex items-center gap-2">
                    @csrf @method('PATCH')
                    <select name="status" class="border-gray-300 rounded-md shadow-sm text-sm">
                        @foreach (App\Enums\EnquiryStatus::cases() as $option)
                            <option value="{{ $option->value }}" @selected($enquiry->status === $option)>{{ $option->label() }}</option>
                        @endforeach
                    </select>
                    <x-primary-button>Update status</x-primary-button>
                </form>
                @can('delete', $enquiry)
                    <form method="POST" action="{{ route('admin.enquiries.destroy', $enquiry) }}" onsubmit="return confirm('Delete this enquiry?')">
                        @csrf @method('DELETE')
                        <button class="text-red-600 hover:underline">Delete</button>
                    </form>
                @endcan
            </div>
            <a href="{{ route('admin.enquiries.index') }}" class="inline-block text-gray-600 hover:underline">← All enquiries</a>
        </div>
    </div>
</x-app-layout>
