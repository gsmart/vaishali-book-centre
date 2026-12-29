<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between gap-4">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">Plans</h2>
            <a href="{{ route('admin.plans.create') }}" class="inline-flex items-center px-4 py-2 bg-gray-800 rounded-md text-xs font-semibold text-white uppercase tracking-widest hover:bg-gray-700">Add plan</a>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <p class="mb-4 text-sm text-gray-600">Plans open more than one thing for a period. Customers see them under Subscription.</p>
            <div class="bg-white shadow-sm rounded-lg overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200 text-sm">
                    <thead class="bg-gray-50 text-left text-gray-600"><tr>@foreach (['Name', 'Opens', 'Price', 'Months', 'On the site', 'Orders', ''] as $heading)<th class="px-4 py-3">{{ $heading }}</th>@endforeach</tr></thead>
                    <tbody class="divide-y divide-gray-100">
                        @forelse ($plans as $plan)
                            <tr>
                                <td class="px-4 py-3 font-medium">{{ $plan->name }}</td>
                                <td class="px-4 py-3">{{ implode('. ', $plan->benefits()) }}</td>
                                <td class="px-4 py-3 whitespace-nowrap">{{ App\Support\Money::format($plan->price_paise) }}</td>
                                <td class="px-4 py-3">{{ $plan->months }}</td>
                                <td class="px-4 py-3">{{ $plan->is_active ? 'Yes' : 'Hidden' }}</td>
                                <td class="px-4 py-3">{{ $plan->orders_count }}</td>
                                <td class="px-4 py-3 text-right whitespace-nowrap">
                                    <a href="{{ route('admin.plans.edit', $plan) }}" class="text-indigo-600 hover:underline">Edit</a>
                                    @unless ($plan->orders_count)<form method="POST" action="{{ route('admin.plans.destroy', $plan) }}" class="inline" onsubmit="return confirm('Delete this plan?')">@csrf @method('DELETE')<button class="ms-3 text-red-600 hover:underline">Delete</button></form>@endunless
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="px-4 py-6 text-center text-gray-500">No plans yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</x-app-layout>
