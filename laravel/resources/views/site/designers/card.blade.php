<article class="vbc-designer-card">
    <a class="vbc-designer-cover" href="{{ $profile->url() }}"><img src="{{ $profile->photoUrls()[0] ?? App\Support\Uploads::url(null) }}" width="600" height="600" loading="lazy" alt="Work by {{ $profile->publicName() }}"></a>
    <h3><a href="{{ $profile->url() }}">{{ $profile->publicName() }}</a>@if ($profile->is_demo) <span class="vbc-demo">Demo</span>@endif</h3>
    <p>{{ $profile->specialisation }}</p>
    <p class="vbc-designer-skills">{{ implode(', ', $profile->skillLabels()) }}</p>
</article>
