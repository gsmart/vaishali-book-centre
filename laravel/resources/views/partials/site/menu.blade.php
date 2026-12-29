{{-- $only: 'right' prints just the items to the right of the logo. The left list holds
     every item because the theme builds the mobile menu from it; CSS hides the extras. --}}
@php
    $studio = App\Enums\Feature::DesignStudio->isListed() ? [['Custom Design Studio', route('design-studio')]] : [];
    $items = [
        ['Home', route('home'), ['home']],
        ['About Us', route('about'), ['about']],
        ['VBC OG', route('catalogue.index'), ['catalogue.*', 'digital.*', 'archive'], [
            ['Catalogue', route('catalogue.index')],
            ...(App\Enums\Feature::DigitalLibrary->isListed() ? [['Digital Catalogues', route('digital.index')]] : []),
            ['Archive', route('archive')],
        ]],
        ['Jewel Pitara', route('boxes.index'), ['boxes.*']],
        App\Enums\Feature::DesignersGallery->isListed()
            ? ["Designers' Gallery", route('designers.index'), ['designers.*', 'designs.*', 'design-studio'], [
                ['Design Showcase', route('designers.index')],
                ['Design Vault', route('designs.index')],
                ...$studio,
            ]]
            : ['Jewel Designs', route('designs.index'), ['designs.*']],
        ['Services', route('photography'), ['photography', 'social-media', 'ai', 'videography'], [
            ['Jewel Pitara', route('boxes.index')],
            ['Designs', route('designs.index')],
            ...(App\Enums\Feature::DesignersGallery->isListed() ? [] : $studio),
            ['Social Media', route('social-media')],
            ...(App\Enums\Feature::AiVideos->isListed() ? [['AI', route('ai')]] : []),
            ['Photography', route('photography')],
            ['Videography', route('videography')],
        ]],
        ['Subscription', route('subscription'), ['subscription']],
        ['Contact Us', route('contact'), ['contact']],
    ];
@endphp
<nav @if (($only ?? null) !== 'right') id="main-navigation" @endif>
    <ul class="menu">
        @foreach (($only ?? null) === 'right' ? array_slice($items, 4) : $items as $item)
            <li @class(['level-0 menu-item', 'menu-item-has-children' => isset($item[3]), 'current-menu-item' => request()->routeIs(...$item[2])])>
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
