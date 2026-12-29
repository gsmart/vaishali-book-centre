@php use App\Enums\OrderStatus; use App\Support\Money; @endphp
<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">{{ $order->code() }} <span class="font-normal text-gray-600">{{ $order->user->name }}</span> @if ($order->is_test)<span class="rounded bg-purple-100 px-1.5 text-sm font-normal text-purple-800">Test</span>@endif</h2>
    </x-slot>

    <div class="py-8">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 grid gap-6 lg:grid-cols-3">
            <div class="lg:col-span-2 min-w-0 space-y-6">
                <div class="bg-white shadow-sm rounded-lg p-6">
                    <x-input-error :messages="$errors->all()" class="mb-4" />
                    <dl class="grid gap-x-6 gap-y-3 text-sm sm:grid-cols-[10rem_1fr] break-words">
                        <dt class="text-gray-500">Status</dt><dd>@include('admin.partials.status-badge', ['status' => $order->status])</dd>
                        <dt class="text-gray-500">For</dt><dd>{{ $order->item_name }}, {{ $order->period() }}</dd>
                        <dt class="text-gray-500">Amount</dt><dd>{{ $order->amount_paise ? Money::format($order->amount_paise) : 'Free' }}</dd>
                        <dt class="text-gray-500">Customer</dt><dd>{{ $order->user->name }}, {{ $order->user->email }}{{ $order->user->phone ? ', '.$order->user->phone : '' }}</dd>
                        <dt class="text-gray-500">Account code on pages</dt><dd>{{ $order->user->accountCode() }}</dd>
                        <dt class="text-gray-500">How to pay</dt><dd>{{ $order->driver->label() }}</dd>
                        @if ($order->grant)<dt class="text-gray-500">Access</dt><dd>{{ $order->grant->state() }}, {{ $order->grant->starts_at->local('d M Y') }} to {{ $order->grant->ends_at->local('d M Y') }}</dd>@endif
                    </dl>
                    @foreach ($order->payments as $payment)
                        <p class="mt-4 border-t pt-4 text-sm">{{ $payment->paid_on->format('d M Y') }}: <strong>{{ Money::format($payment->amount_paise) }}</strong> {{ $payment->method->label() }} {{ $payment->reference }} @if ($payment->recorder)<span class="text-gray-500">by {{ $payment->recorder->name }}</span>@endif</p>
                    @endforeach
                </div>
                @include('admin.activity.table')
            </div>
            <div class="space-y-6">
                @if ($order->status->canBePaid())
                    <form method="POST" action="{{ route('admin.orders.step', [$order, 'paid']) }}" class="bg-white shadow-sm rounded-lg p-6 space-y-4">
                        @csrf
                        <h3 class="font-medium">The customer paid {{ Money::format($order->amount_paise) }}</h3>
                        @include('admin.orders.payment-fields')
                        <x-primary-button>Mark as paid and open access</x-primary-button>
                    </form>
                @endif
                @if ($order->status->canBePaid() || $order->status === OrderStatus::Paid)
                    @php $step = $order->status === OrderStatus::Paid ? 'refund' : 'cancel'; @endphp
                    <form method="POST" action="{{ route('admin.orders.step', [$order, $step]) }}" class="bg-white shadow-sm rounded-lg p-6 space-y-4">
                        @csrf
                        <h3 class="font-medium">{{ $step === 'refund' ? 'Refund' : 'Cancel this order' }}</h3>
                        @if ($step === 'refund')<p class="text-sm text-gray-600">Send the money back yourself first. This writes it down and stops the access.</p>@endif
                        <x-text-input name="note" id="step-note" class="block w-full text-sm" maxlength="500" placeholder="Reason" aria-label="Reason" required />
                        <x-secondary-button type="submit">{{ $step === 'refund' ? 'Refunded, stop the access' : 'Cancel order' }}</x-secondary-button>
                    </form>
                @endif
                @if ($order->grant)<p class="text-sm"><a class="text-indigo-600 underline" href="{{ route('admin.access.index', ['q' => $order->user->email]) }}">Change this customer's access</a></p>@endif
            </div>
        </div>
    </div>
</x-app-layout>
