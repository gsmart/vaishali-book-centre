<x-app-layout>
    <x-slot name="header"><h2 class="font-semibold text-xl text-gray-800 leading-tight">{{ $plan->exists ? $plan->name : 'Add plan' }}</h2></x-slot>

    <div class="py-8">
        <form method="POST" action="{{ $plan->exists ? route('admin.plans.update', $plan) : route('admin.plans.store') }}" class="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8" x-data="{ scope: @js(old('scope', $plan->scope?->value ?? 'library')) }">
            @csrf @if ($plan->exists) @method('PUT') @endif
            <div class="bg-white shadow-sm rounded-lg p-6 space-y-5">
                <x-input-error :messages="$errors->all()" />
                @if ($plan->exists)<p class="text-sm text-gray-600">Changing what a plan opens also changes it for customers who already have it. Price and months count for new orders only.</p>@endif
                <div><x-input-label for="name" value="Name" /><x-text-input id="name" name="name" class="mt-1 block w-full" :value="old('name', $plan->name)" maxlength="120" required /></div>
                <div><x-input-label for="description" value="Short text (optional)" /><x-text-input id="description" name="description" class="mt-1 block w-full" :value="old('description', $plan->description)" maxlength="500" /></div>
                <div class="grid sm:grid-cols-2 gap-4">
                    <div>
                        <x-input-label for="scope" value="Opens" />
                        <select id="scope" name="scope" x-model="scope" class="mt-1 block w-full border-gray-300 rounded-md shadow-sm">@foreach (App\Enums\PlanScope::cases() as $scope)<option value="{{ $scope->value }}">{{ $scope->label() }}</option>@endforeach</select>
                    </div>
                    <div x-show="scope === 'collection'">
                        <x-input-label for="category_id" value="Collection" />
                        <select id="category_id" name="category_id" class="mt-1 block w-full border-gray-300 rounded-md shadow-sm"><option value="">Choose</option>@foreach ($collections as $category)<option value="{{ $category->id }}" @selected((string) $category->id === (string) old('category_id', $plan->category_id))>{{ $category->fullName() }}</option>@endforeach</select>
                    </div>
                </div>
                <label class="flex gap-2 text-sm" x-show="scope !== 'vault'"><input type="checkbox" name="includes_vault" value="1" class="mt-0.5 rounded border-gray-300" @checked(old('_token') ? old('includes_vault') : $plan->includes_vault)> <span>Also opens the members-only designs in the Design Vault</span></label>
                <div class="grid sm:grid-cols-3 gap-4">
                    <div><x-input-label for="price" value="Price (₹)" /><x-text-input id="price" name="price" type="number" min="1" step="0.01" required class="mt-1 block w-full" :value="old('price', $plan->price_paise ? $plan->price_paise / 100 : '')" /></div>
                    <div><x-input-label for="months" value="Months" /><x-text-input id="months" name="months" type="number" min="1" max="120" required class="mt-1 block w-full" :value="old('months', $plan->months)" /></div>
                    <div><x-input-label for="sort_order" value="Order in the list" /><x-text-input id="sort_order" name="sort_order" type="number" min="0" class="mt-1 block w-full" :value="old('sort_order', $plan->sort_order)" /></div>
                </div>
                <label class="flex gap-2 text-sm"><input type="checkbox" name="is_active" value="1" class="mt-0.5 rounded border-gray-300" @checked(old('_token') ? old('is_active') : $plan->is_active)> <span>Show on the site</span></label>
                <div class="flex items-center gap-4"><x-primary-button>Save</x-primary-button><a href="{{ route('admin.plans.index') }}" class="text-sm text-gray-600 hover:underline">Cancel</a></div>
            </div>
        </form>
    </div>
</x-app-layout>
