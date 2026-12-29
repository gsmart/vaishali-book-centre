<article class="vbc-plan">
    <h3>{{ $plan->name }}</h3>
    <p class="vbc-plan-price">{{ App\Support\Money::format($plan->price_paise) }} <small>for {{ $plan->months }} {{ Str::plural('month', $plan->months) }}</small></p>
    @if ($plan->description)<p>{{ $plan->description }}</p>@endif
    <ul>@foreach ($plan->benefits() as $benefit)<li>{{ $benefit }}</li>@endforeach</ul>
    @include('site.digital.buy', ['type' => 'plan', 'item' => $plan, 'label' => 'Order this plan'])
</article>
