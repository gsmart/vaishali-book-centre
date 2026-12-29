<div class="bg-white shadow-sm rounded-lg overflow-x-auto">
    <table class="min-w-full divide-y divide-gray-200 text-sm">
        <thead class="bg-gray-50 text-left text-gray-600"><tr><th class="px-4 py-3">When</th><th class="px-4 py-3">Who</th><th class="px-4 py-3">What</th></tr></thead>
        <tbody class="divide-y divide-gray-100">
            @forelse ($activities as $activity)
                <tr class="align-top">
                    <td class="px-4 py-3 whitespace-nowrap text-gray-500">{{ $activity->created_at->local() }}</td>
                    <td class="px-4 py-3 whitespace-nowrap">{{ $activity->user_name }}</td>
                    <td class="px-4 py-3">{{ $activity->description }}@if ($activity->note)<div class="mt-1 text-gray-500">Reason: {{ $activity->note }}</div>@endif</td>
                </tr>
            @empty
                <tr><td colspan="3" class="px-4 py-6 text-center text-gray-500">Nothing recorded yet.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
