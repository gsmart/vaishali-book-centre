<?php

namespace App\Services;

use App\Contracts\Sellable;
use App\Enums\OrderStatus;
use App\Enums\PaymentDriver;
use App\Enums\PaymentMethod;
use App\Mail\OrderUpdate;
use App\Models\AccessGrant;
use App\Models\Activity;
use App\Models\Order;
use App\Models\User;
use App\Support\Money;
use App\Support\PaymentSettings;
use App\Support\Settings;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\ValidationException;

/** Every kind of payment follows the same path: an order, a payment, then access. */
class Orders
{
    public function __construct(private readonly PaymentSettings $payments, private readonly Settings $settings) {}

    /** Ordered on the website. A second click gives the same order back while it is unpaid and nothing changed. */
    public function place(User $user, Sellable&Model $item): Order
    {
        if (! $item->isForSale()) {
            throw ValidationException::withMessages(['order' => 'This cannot be ordered at the moment.']);
        }

        $driver = $this->payments->driverFor($user);

        $order = DB::transaction(function () use ($user, $item, $driver) {
            User::lockForUpdate()->findOrFail($user->id);
            $open = Order::where('user_id', $user->id)->whereMorphedTo('item', $item)
                ->whereIn('status', [OrderStatus::Pending, OrderStatus::Failed])->where('driver', $driver)->latest('id')->first();

            return $open && $open->amount_paise === $item->price_paise && $open->months === $item->months && $open->item_name === $item->saleName()
                ? $open
                : $this->create($user, $item, $item->price_paise, $item->months, $driver, $driver->isTest());
        });

        if ($order->wasRecentlyCreated && ! $driver->isTest()) {
            $this->tellCustomer($order, 'We have your order', 'The page shows how to pay. Your access opens as soon as we have received the payment.');
            $this->tellTeam($order, 'New order');
        }

        return $order;
    }

    /** Added by the team: paid outside the website, or given for free with a reason. */
    public function add(User $user, Sellable&Model $item, int $paise, int $months, bool $test, ?PaymentMethod $method, ?string $reference, ?string $paidOn, ?string $note, User $by): Order
    {
        $order = DB::transaction(function () use ($user, $item, $paise, $months, $test, $method, $reference, $paidOn, $note, $by) {
            $order = $this->create($user, $item, $paise, $months, PaymentDriver::Manual, $test, $by);
            $this->pay($order, $method, $reference, $paidOn, $by, $note);

            return $order;
        });

        $this->tellAccessIsOpen($order);

        return $order;
    }

    /** Safe to call twice: a provider may report the same payment more than once. */
    public function markPaid(Order $order, PaymentMethod $method, ?string $reference = null, ?string $paidOn = null, ?User $by = null): void
    {
        $paid = $this->change($order, function () use ($order, $method, $reference, $paidOn, $by) {
            if ($order->status === OrderStatus::Paid) {
                return false;
            }

            $this->mustBe($order->status->canBePaid());
            $this->pay($order, $method, $reference, $paidOn, $by);

            return true;
        });

        $paid && $this->tellAccessIsOpen($order);
    }

    public function markFailed(Order $order): void
    {
        $this->change($order, function () use ($order) {
            $this->mustBe($order->status->canBePaid());
            $order->forceFill(['status' => OrderStatus::Failed])->save();
            $this->log($order, 'Payment failed');
        });
    }

    public function cancel(Order $order, ?string $note = null): void
    {
        $this->change($order, function () use ($order, $note) {
            $this->mustBe($order->status->canBePaid());
            $order->forceFill(['status' => OrderStatus::Cancelled])->save();
            $this->log($order, 'Cancelled', $note);
        });
    }

    /** Writes the returned money down and stops the access. It does not send money. */
    public function refund(Order $order, string $reason, User $by): void
    {
        $this->change($order, function () use ($order, $reason, $by) {
            $this->mustBe($order->status === OrderStatus::Paid);
            $payment = $order->payments()->where('amount_paise', '>', 0)->first();

            if ($payment) {
                $order->payments()->create([
                    'amount_paise' => -$payment->amount_paise, 'method' => $payment->method, 'reference' => $payment->reference,
                    'paid_on' => now(config('vbc.timezone'))->toDateString(), 'recorded_by' => $by->id,
                ]);
            }

            $order->grant?->forceFill(['revoked_at' => $order->grant->revoked_at ?? now()])->save();
            $order->forceFill(['status' => OrderStatus::Refunded])->save();
            $this->log($order, 'Refunded '.Money::format($order->amount_paise).' and stopped the access', $reason);
        });

        $this->tellCustomer($order, 'Your order was refunded', 'The access of this order has ended.');
    }

    private function create(User $user, Sellable&Model $item, int $paise, int $months, PaymentDriver $driver, bool $test, ?User $by = null): Order
    {
        $order = (new Order)->forceFill([
            'user_id' => $user->id, 'item_type' => $item->getMorphClass(), 'item_id' => $item->getKey(),
            'item_name' => $item->saleName(), 'months' => $months, 'amount_paise' => $paise,
            'driver' => $driver, 'is_test' => $test, 'created_by' => $by?->id,
        ]);
        $order->save();
        $this->log($order, "Ordered {$order->item_name} for {$order->period()}, ".Money::format($paise));

        return $order;
    }

    private function pay(Order $order, ?PaymentMethod $method, ?string $reference, ?string $paidOn, ?User $by, ?string $note = null): void
    {
        if ($order->amount_paise && $method) {
            $order->payments()->create([
                'amount_paise' => $order->amount_paise, 'method' => $method, 'reference' => $reference,
                'paid_on' => $paidOn ?? now(config('vbc.timezone'))->toDateString(), 'recorded_by' => $by?->id,
            ]);
        }

        $order->forceFill(['status' => OrderStatus::Paid, 'paid_at' => now()])->save();
        $how = implode(', ', array_filter([$method?->label(), $reference]));
        $this->log($order, $order->amount_paise ? 'Paid '.Money::format($order->amount_paise)." ({$how})" : 'Given for free', $note);
        $this->grant($order);
    }

    /** Renewing early adds the new months after the ones that are left. */
    private function grant(Order $order): void
    {
        $lastEnd = AccessGrant::where('user_id', $order->user_id)->where('item_type', $order->item_type)->where('item_id', $order->item_id)
            ->whereNull('revoked_at')->where('ends_at', '>', now())->lockForUpdate()->latest('ends_at')->first()?->ends_at;
        $start = $lastEnd ?? now();

        (new AccessGrant)->forceFill([
            'user_id' => $order->user_id, 'item_type' => $order->item_type, 'item_id' => $order->item_id, 'order_id' => $order->id,
            'starts_at' => $start, 'ends_at' => $start->copy()->addMonthsNoOverflow($order->months),
        ])->save();
        $order->unsetRelation('grant');
    }

    /** Runs with the order locked and fresh, so two clicks or two reports cannot both succeed. */
    private function change(Order $order, callable $change): mixed
    {
        return DB::transaction(function () use ($order, $change) {
            // The customer first, always in this order: a renewal reads the other access of the same customer.
            User::lockForUpdate()->findOrFail($order->user_id);
            $order->setRawAttributes(Order::lockForUpdate()->findOrFail($order->id)->getAttributes(), true)->unsetRelations();

            return $change();
        });
    }

    private function mustBe(bool $allowed): void
    {
        if (! $allowed) {
            throw ValidationException::withMessages(['order' => 'This order has changed since you opened the page. Please check it and try again.']);
        }
    }

    private function log(Order $order, string $what, ?string $note = null): void
    {
        Activity::record("{$order->code()}: {$what}", $order, $note, 'Payment provider');
    }

    private function tellAccessIsOpen(Order $order): void
    {
        $until = $order->grant()->firstOrFail()->ends_at->local('d M Y');
        $this->tellCustomer($order, 'Your access is open', "You can use it until {$until}. Find it under My Library in your account.");
    }

    private function tellCustomer(Order $order, string $title, string $text): void
    {
        Mail::to($order->user->email)->send(new OrderUpdate($order, $title, $text, route('account.orders.show', $order)));
    }

    private function tellTeam(Order $order, string $title): void
    {
        if ($email = $this->settings->enquiryEmail()) {
            Mail::to($email)->send(new OrderUpdate($order, $title, 'Please check the payment and mark the order as paid.', route('admin.orders.show', $order)));
        }
    }
}
