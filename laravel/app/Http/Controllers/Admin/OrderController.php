<?php

namespace App\Http\Controllers\Admin;

use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\OrderStepRequest;
use App\Http\Requests\Admin\StoreOrderRequest;
use App\Models\AccessPlan;
use App\Models\Activity;
use App\Models\DigitalTitle;
use App\Models\Order;
use App\Services\Orders;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class OrderController extends Controller
{
    public function __construct(private readonly Orders $orders) {}

    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Order::class);
        $status = OrderStatus::tryFrom((string) $request->query('status'));
        $term = $request->string('q')->trim()->toString();
        $number = (int) preg_replace('/^\D*/', '', $term);

        return view('admin.orders.index', [
            'orders' => Order::with('user')
                ->when($status, fn ($q) => $q->where('status', $status))
                ->when($term !== '', fn ($q) => $q->where(fn ($q) => $q->where('item_name', 'like', "%{$term}%")
                    ->orWhereHas('user', fn ($q) => $q->whereAny(['name', 'email', 'phone'], 'like', "%{$term}%"))
                    ->when($number, fn ($q) => $q->orWhere('id', $number))))
                ->latest('id')->paginate(25)->withQueryString(),
            'status' => $status,
            'counts' => Order::selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status'),
        ]);
    }

    public function create(): View
    {
        Gate::authorize('manage', Order::class);

        return view('admin.orders.create', [
            'titles' => DigitalTitle::where('is_free', false)->orderBy('title')->get(),
            'plans' => AccessPlan::orderBy('sort_order')->orderBy('name')->get(),
        ]);
    }

    public function store(StoreOrderRequest $request): RedirectResponse
    {
        $order = $this->orders->add(
            $request->customer(), $request->item(), $request->paise(), $request->integer('months'), $request->boolean('is_test'),
            $request->enum('method', PaymentMethod::class), $request->validated('reference'), $request->validated('paid_on'), $request->validated('note'), $request->user(),
        );

        return redirect()->route('admin.orders.show', $order)->with('status', 'Order saved and access opened.');
    }

    public function show(Order $order): View
    {
        Gate::authorize('manage', Order::class);

        return view('admin.orders.show', [
            'order' => $order->load(['user', 'item', 'payments.recorder', 'grant']),
            'activities' => Activity::whereMorphedTo('subject', $order)->latest('id')->get(),
        ]);
    }

    /** $step is limited in routes/web.php. */
    public function step(OrderStepRequest $request, Order $order, string $step): RedirectResponse
    {
        match ($step) {
            'paid' => $this->orders->markPaid($order, $request->enum('method', PaymentMethod::class), $request->validated('reference'), $request->validated('paid_on'), $request->user()),
            'cancel' => $this->orders->cancel($order, $request->validated('note')),
            'refund' => $this->orders->refund($order, $request->validated('note'), $request->user()),
        };

        return back()->with('status', ['paid' => 'Marked as paid. The access is open.', 'cancel' => 'Order cancelled.', 'refund' => 'Refund written down and access stopped.'][$step]);
    }
}
