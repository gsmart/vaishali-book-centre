{{-- Order button. $type: 'title' or 'plan', $item, $label --}}
@if (App\Enums\Feature::OnlineOrders->isOpen())
    @auth
        <form method="post" action="{{ route('orders.store', [$type, $item->id]) }}">@csrf<button type="submit" class="button vbc-solid-button">{{ $label }}</button></form>
    @else
        <a class="button vbc-solid-button" href="{{ route('login') }}" data-account-open="login">Log in to order</a>
    @endauth
@else
    <a class="button vbc-solid-button" href="{{ route('contact', ['about' => $item->saleName()]) }}#contact-form">Contact us to order</a>
@endif
