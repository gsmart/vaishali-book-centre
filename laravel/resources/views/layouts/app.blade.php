@php
    $user = auth()->user();
    $menu = App\Support\AdminMenu::for($user);
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ config('app.name', 'Laravel') }}</title>

        <!-- Fonts -->
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=figtree:400,500,600&display=swap" rel="stylesheet" />

        <!-- Scripts -->
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="font-sans antialiased">
        <div class="min-h-screen bg-gray-100" x-data="{ open: false }" @keydown.escape.window="open = false">
            @if ($menu)
                @include('layouts.sidebar')
            @endif

            <div @class(['lg:pl-60' => $menu])>
                {{-- Top bar: on phones for everyone, and always for people without a sidebar --}}
                <div @class(['flex h-16 items-center justify-between border-b border-gray-200 bg-white px-4 sm:px-6', 'lg:hidden' => $menu])>
                    <a href="{{ route('dashboard') }}"><x-application-logo class="h-10 w-auto" /></a>
                    @if ($menu)
                        <button type="button" @click="open = true" :aria-expanded="open" aria-controls="sidebar" aria-label="Open menu" class="-me-2 rounded-md p-2 text-gray-600 hover:bg-gray-100">
                            <svg class="h-6 w-6" stroke="currentColor" fill="none" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" /></svg>
                        </button>
                    @else
                        <div class="flex items-center gap-5 text-sm text-gray-600">@include('layouts.account-links')</div>
                    @endif
                </div>

                @isset($header)
                    <header class="bg-white shadow">
                        <div class="max-w-7xl mx-auto py-6 px-4 sm:px-6 lg:px-8">
                            {{ $header }}
                        </div>
                    </header>
                @endisset

                <main>
                    @include('admin.partials.flash')
                    {{ $slot }}
                </main>
            </div>
        </div>
    </body>
</html>
