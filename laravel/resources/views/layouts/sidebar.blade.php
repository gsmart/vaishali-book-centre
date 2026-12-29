{{-- The pages come from App\Support\AdminMenu. --}}
<div x-show="open" x-cloak @click="open = false" class="fixed inset-0 z-30 bg-gray-900/40 lg:hidden"></div>
<aside id="sidebar" :class="{ 'max-lg:-translate-x-full max-lg:invisible': ! open }"
    class="fixed inset-y-0 left-0 z-40 flex w-60 flex-col border-r border-gray-200 bg-white transition-transform duration-200 max-lg:-translate-x-full max-lg:invisible">
    <div class="flex h-16 shrink-0 items-center justify-between px-5">
        <a href="{{ route('dashboard') }}"><x-application-logo class="h-10 w-auto" /></a>
        <button type="button" @click="open = false" aria-label="Close menu" class="-me-2 p-2 text-2xl leading-none text-gray-500 lg:hidden">&times;</button>
    </div>

    <nav class="flex-1 space-y-5 overflow-y-auto px-3 pb-6 pt-2 text-sm" aria-label="Admin">
        @foreach (['' => [['label' => 'Dashboard', 'url' => route('dashboard'), 'active' => request()->routeIs('dashboard')]]] + $menu as $group => $items)
            <div>
                @if ($group)<h2 class="mb-1 px-3 text-xs font-medium text-gray-400">{{ $group }}</h2>@endif
                <ul>
                    @foreach ($items as $item)
                        <li>
                            <a href="{{ $item['url'] }}" @if ($item['active']) aria-current="page" @endif
                                @class(['block rounded-md px-3 py-1.5', 'bg-gray-100 font-medium text-gray-900' => $item['active'], 'text-gray-600 hover:bg-gray-50 hover:text-gray-900' => ! $item['active']])>{{ $item['label'] }}</a>
                        </li>
                    @endforeach
                </ul>
            </div>
        @endforeach
    </nav>

    <div class="shrink-0 border-t border-gray-200 px-6 py-4 text-sm">
        <div class="truncate font-medium text-gray-800">{{ $user->name }}</div>
        <div class="text-xs text-gray-500">{{ $user->role->label() }}</div>
        <div class="mt-2 flex gap-4 text-gray-600">@include('layouts.account-links')</div>
    </div>
</aside>
