<?php

namespace App\Http\Controllers\Site;

use App\Enums\Feature;
use App\Enums\OrderStatus;
use App\Enums\PaymentDriver;
use App\Enums\PaymentMethod;
use App\Http\Controllers\Controller;
use App\Models\AccessPlan;
use App\Models\DigitalTitle;
use App\Models\Order;
use App\Services\Orders;
use App\Support\PaymentSettings;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class OrderController extends Controller
{
    public function __construct(private readonly Orders $orders) {}

    /** $type is limited in routes/web.php. */
    public function store(Request $request, string $type, int $id): RedirectResponse
    {
        $item = $type === 'title' ? DigitalTitle::published()->findOrFail($id) : AccessPlan::onSale()->findOrFail($id);
        $order = $this->orders->place($request->user(), $item);

        return redirect($order->driver->gateway()->url($order));
    }

    public function show(Order $order, PaymentSettings $settings): View
    {
        Gate::authorize('view', $order);

        return view('site.account.order', ['order' => $order->load(['item', 'grant', 'payments']), 'instructions' => $settings->instructions()]);
    }

    public function cancel(Order $order): RedirectResponse
    {
        Gate::authorize('view', $order);
        $this->orders->cancel($order);

        return redirect()->route('account.orders.show', $order)->with('account_status', 'Order cancelled.');
    }

    public function simulator(Order $order): View|RedirectResponse
    {
        $this->authorizeSimulator($order);

        return $order->status->canBePaid() ? view('site.account.simulator', compact('order')) : redirect()->route('account.orders.show', $order);
    }

    public function simulate(Request $request, Order $order): RedirectResponse
    {
        $this->authorizeSimulator($order);
        $result = $request->validate(['result' => ['required', 'in:success,failure,cancel']])['result'];

        match ($result) {
            'success' => $this->orders->markPaid($order, PaymentMethod::Simulator, 'SIM-'.$order->id),
            'failure' => $this->orders->markFailed($order),
            'cancel' => $this->orders->cancel($order),
        };

        return redirect()->route('account.orders.show', $order);
    }

    /** Checked again here: the order may be older than a change of the payment settings. */
    private function authorizeSimulator(Order $order): void
    {
        Gate::authorize('view', $order);
        abort_unless($order->driver === PaymentDriver::Simulator && $order->status !== OrderStatus::Refunded
            && Feature::OnlineOrders->isOpen()
            && (! app()->isProduction() || auth()->user()->isTeam()), 404);
    }
}
