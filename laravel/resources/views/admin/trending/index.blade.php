<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">Trending Products</h2>
    </x-slot>

    <div class="py-8">
        <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 space-y-10">
            <x-input-error :messages="$errors->all()" />

            <section>
                <div class="flex items-baseline justify-between">
                    <h3 class="font-semibold text-gray-800">On the home page</h3>
                    <span class="text-sm text-gray-500">{{ $items->count() }} of {{ App\Services\TrendingProducts::MAX }} chosen</span>
                </div>

                @if ($visibleIds->isEmpty())
                    <p class="mt-2 text-sm text-gray-600">
                        {{ $items->isEmpty() ? 'You have not chosen any products yet' : 'None of the products you chose are shown on the site' }}, so the home page picks for you:
                        {{ $automatic->map->displayName()->join(', ', ' and ') ?: 'nothing yet, add products first' }}.
                    </p>
                @endif

                @if ($items->isNotEmpty())
                    <ol class="mt-3 bg-white shadow-sm rounded-lg divide-y divide-gray-100">
                        @foreach ($items as $item)
                            <li class="flex items-center gap-3 px-4 py-3 text-sm">
                                <span class="w-5 text-gray-400">{{ $loop->iteration }}</span>
                                <img src="{{ $item->product->previewUrl() }}" alt="" class="h-12 w-12 rounded object-cover">
                                <div class="flex-1 min-w-0">
                                    <div class="font-medium truncate">{{ $item->product->displayName() }}</div>
                                    <div class="text-xs text-gray-500">
                                        {{ $item->product->code }}
                                        @unless ($visibleIds->contains($item->id))<span class="text-red-600">Hidden: not shown on the site</span>@endunless
                                    </div>
                                </div>
                                <form method="POST" action="{{ route('admin.trending.update', $item) }}" class="flex">
                                    @csrf @method('PUT')
                                    <button name="move" value="up" aria-label="Move {{ $item->product->displayName() }} up" class="px-2 py-1 text-lg text-gray-600 hover:text-black disabled:opacity-25" @disabled($loop->first)>&uarr;</button>
                                    <button name="move" value="down" aria-label="Move {{ $item->product->displayName() }} down" class="px-2 py-1 text-lg text-gray-600 hover:text-black disabled:opacity-25" @disabled($loop->last)>&darr;</button>
                                </form>
                                <form method="POST" action="{{ route('admin.trending.destroy', $item) }}">
                                    @csrf @method('DELETE')
                                    <button class="text-red-600 hover:underline">Remove</button>
                                </form>
                            </li>
                        @endforeach
                    </ol>
                @endif
            </section>

            <section id="add">
                <h3 class="font-semibold text-gray-800">Add a product</h3>
                @if ($isFull)
                    <p class="mt-2 text-sm text-gray-600">You have chosen the most that fit. Remove one to add another.</p>
                @endif

                <div class="mt-3 flex flex-wrap items-center justify-between gap-3">
                    <nav class="flex gap-4 text-sm" aria-label="Product type">
                        @foreach (App\Enums\ProductType::cases() as $case)
                            <a href="{{ route('admin.trending.index', ['type' => $case->value]) }}#add" @if ($case === $type) aria-current="page" @endif
                                class="pb-1 border-b-2 {{ $case === $type ? 'border-gray-800 font-medium text-gray-900' : 'border-transparent text-gray-500 hover:text-gray-800' }}">{{ $case->label() }}</a>
                        @endforeach
                    </nav>
                    <form method="GET" action="{{ route('admin.trending.index') }}#add" class="flex gap-2">
                        <input type="hidden" name="type" value="{{ $type->value }}">
                        <input type="search" name="q" value="{{ request('q') }}" placeholder="Search name or code" aria-label="Search name or code" class="border-gray-300 rounded-md shadow-sm text-sm">
                        <x-secondary-button type="submit">Search</x-secondary-button>
                    </form>
                </div>

                <ul class="mt-4 grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-4 gap-4">
                    @forelse ($products as $product)
                        <li class="bg-white shadow-sm rounded-lg overflow-hidden text-sm flex flex-col">
                            <img src="{{ $product->previewUrl() }}" alt="" loading="lazy" class="w-full aspect-square object-cover">
                            <div class="p-3 flex-1">
                                <div class="font-medium">{{ $product->displayName() }}</div>
                                <div class="text-xs text-gray-500">{{ $product->code }}</div>
                            </div>
                            <form method="POST" action="{{ route('admin.trending.store') }}" class="px-3 pb-3">
                                @csrf
                                <input type="hidden" name="type" value="{{ $type->value }}">
                                <input type="hidden" name="id" value="{{ $product->id }}">
                                <x-secondary-button type="submit" class="w-full justify-center disabled:opacity-25" :disabled="$isFull" aria-label="Add {{ $product->displayName() }}">Add</x-secondary-button>
                            </form>
                        </li>
                    @empty
                        <li class="col-span-full py-6 text-center text-gray-500">{{ request('q') ? 'Nothing matches your search.' : 'No products to add here. Only products shown on the site are listed.' }}</li>
                    @endforelse
                </ul>
                <div class="mt-4">{{ $products->fragment('add')->links() }}</div>
            </section>
        </div>
    </div>
</x-app-layout>
