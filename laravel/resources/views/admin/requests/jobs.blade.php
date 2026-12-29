<x-app-layout>
    <x-slot name="header"><h2 class="font-semibold text-xl text-gray-800 leading-tight">My jobs</h2></x-slot>

    <div class="py-8">
        <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8">
            <ul class="bg-white shadow-sm rounded-lg divide-y divide-gray-100 text-sm">
                @forelse ($jobs as $job)
                    <li><a href="{{ route('admin.requests.show', $job) }}" class="flex flex-wrap items-center justify-between gap-3 px-5 py-4 hover:bg-gray-50">
                        <span class="min-w-0"><span class="font-medium text-gray-900">{{ $job->code() }}</span> <span class="text-gray-600">{{ Str::limit($job->designer_brief, 70) }}</span></span>
                        <span class="flex items-center gap-3 text-gray-500">@if ($job->due_on && ! $job->status->isClosed())Due {{ $job->due_on->format('d M Y') }}@endif @include('admin.partials.status-badge', ['status' => $job->status])</span>
                    </a></li>
                @empty
                    <li class="px-5 py-6 text-center text-gray-500">No jobs yet. VBC will tell you when a customer's request suits you.</li>
                @endforelse
            </ul>
            <div class="mt-4">{{ $jobs->links() }}</div>
        </div>
    </div>
</x-app-layout>
