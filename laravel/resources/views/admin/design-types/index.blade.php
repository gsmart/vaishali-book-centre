<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">Masters: Design types</h2>
    </x-slot>

    <div class="py-8">
        <div class="max-w-4xl mx-auto sm:px-6 lg:px-8">
            <p class="mb-4 px-4 sm:px-0 text-sm text-gray-600">The formats a design can be available in. You tick these on each catalogue and design.</p>

            <form method="POST" action="{{ route('admin.design-types.store') }}" class="mb-4 px-4 sm:px-0 flex flex-wrap gap-2">
                @csrf
                <x-text-input name="name" placeholder="New design type" aria-label="New design type" maxlength="60" required />
                <x-primary-button>Add</x-primary-button>
            </form>
            <x-input-error :messages="$errors->all()" class="mb-4" />

            <div class="bg-white shadow-sm sm:rounded-lg overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200 text-sm">
                    <thead class="bg-gray-50 text-left text-gray-600">
                        <tr><th class="px-4 py-3">Name</th><th class="px-4 py-3">Order</th><th class="px-4 py-3">Show</th><th class="px-4 py-3">Used by</th><th class="px-4 py-3"></th></tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @forelse ($types as $type)
                            <tr>
                                <td class="px-4 py-3"><x-text-input form="type-{{ $type->id }}" name="name" :value="$type->name" aria-label="Name" maxlength="60" class="text-sm" required /></td>
                                <td class="px-4 py-3"><x-text-input form="type-{{ $type->id }}" name="sort_order" type="number" min="0" :value="$type->sort_order" aria-label="Order" class="w-20 text-sm" required /></td>
                                <td class="px-4 py-3"><input form="type-{{ $type->id }}" type="checkbox" name="is_active" value="1" aria-label="Show" class="rounded border-gray-300" @checked($type->is_active)></td>
                                <td class="px-4 py-3">{{ $type->catalogues_count + $type->designs_count }}</td>
                                <td class="px-4 py-3 text-right whitespace-nowrap">
                                    <form id="type-{{ $type->id }}" method="POST" action="{{ route('admin.design-types.update', $type) }}" class="inline">
                                        @csrf @method('PUT')
                                        <button class="text-indigo-600 hover:underline">Save</button>
                                    </form>
                                    <form method="POST" action="{{ route('admin.design-types.destroy', $type) }}" class="inline" onsubmit="return confirm('Delete this design type?')">
                                        @csrf @method('DELETE')
                                        <button class="ms-3 text-red-600 hover:underline">Delete</button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="px-4 py-6 text-center text-gray-500">No design types yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</x-app-layout>
