{{-- $only: 'right' prints just the items to the right of the logo. The left list holds
     every item because the theme builds the mobile menu from it; CSS hides the extras. --}}
@php
    $items = [
        ['Home', route('home'), 'home'],
        ['About Us', route('about'), 'about'],
        ['Catalogue', route('catalogue.index'), 'catalogue.*'],
        ['Packaging & Boxes', route('boxes.index'), 'boxes.*'],
        ['Fine Jewellery', route('designs.index'), 'designs.*'],
        ['Services', route('photography'), 'photography', [['Photography', route('photography')]]],
        // No subscription page has been designed yet, so this opens the contact form.
        ['Subscription', route('contact', ['about' => 'Subscription']), null],
        ['Contact Us', route('contact'), 'contact'],
    ];
@endphp
<nav @if (($only ?? null) !== 'right') id="main-navigation" @endif>
    <ul class="menu">
        @foreach (($only ?? null) === 'right' ? array_slice($items, 4) : $items as $item)
            <li @class(['level-0 menu-item', 'menu-item-has-children' => isset($item[3]), 'current-menu-item' => $item[2] && request()->routeIs($item[2])])>
                <a href="{{ $item[1] }}"><span class="menu-item-text">{{ $item[0] }}</span></a>
                @isset($item[3])
                    <ul class="sub-menu">
                        @foreach ($item[3] as [$label, $url])
                            <li class="level-1 menu-item"><a href="{{ $url }}"><span class="menu-item-text">{{ $label }}</span></a></li>
                        @endforeach
                    </ul>
                @endisset
            </li>
        @endforeach
    </ul>
</nav>
