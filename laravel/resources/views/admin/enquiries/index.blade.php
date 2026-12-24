<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">Box enquiries</h2>
    </x-slot>

    <div class="py-8">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <div class="mb-4 flex gap-2">
                <a href="{{ route('admin.enquiries.index') }}" class="px-3 py-1.5 rounded-md text-sm {{ $status ? 'bg-white text-gray-700 shadow-sm' : 'bg-gray-800 text-white' }}">All</a>
                @foreach (App\Enums\EnquiryStatus::cases() as $option)
                    <a href="{{ route('admin.enquiries.index', ['status' => $option->value]) }}" class="px-3 py-1.5 rounded-md text-sm {{ $status === $option ? 'bg-gray-800 text-white' : 'bg-white text-gray-700 shadow-sm' }}">{{ $option->label() }}</a>
                @endforeach
            </div>

            <div class="bg-white shadow-sm sm:rounded-lg overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200 text-sm">
                    <thead class="bg-gray-50 text-left text-gray-600">
                        <tr>
                            <th class="px-4 py-3">Received</th>
                            <th class="px-4 py-3">Name</th>
                            <th class="px-4 py-3">Phone</th>
                            <th class="px-4 py-3">Box</th>
                            <th class="px-4 py-3">Status</th>
                            <th class="px-4 py-3"></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @forelse ($enquiries as $enquiry)
                            <tr>
                                <td class="px-4 py-3 whitespace-nowrap">{{ $enquiry->created_at->format('d M Y, H:i') }}</td>
                                <td class="px-4 py-3">{{ $enquiry->name }}</td>
                                <td class="px-4 py-3">{{ $enquiry->phone }}</td>
                                <td class="px-4 py-3">{{ $enquiry->box?->name ?? ($enquiry->box_code ? 'Deleted box' : 'Contact form') }} <span class="text-xs text-gray-500">{{ $enquiry->box_code }}</span></td>
                                <td class="px-4 py-3">@include('admin.partials.status-badge', ['status' => $enquiry->status])</td>
                                <td class="px-4 py-3 text-right"><a href="{{ route('admin.enquiries.show', $enquiry) }}" class="text-indigo-600 hover:underline">Open</a></td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="px-4 py-6 text-center text-gray-500">No enquiries.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="mt-4">{{ $enquiries->links() }}</div>
        </div>
    </div>
</x-app-layout>
