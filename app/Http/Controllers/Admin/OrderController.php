<?php

namespace App\Http\Controllers\Admin;

use App\Actions\ChangeOrderStatus;
use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\OrderFilterRequest;
use App\Http\Requests\Admin\UpdateOrderStatusRequest;
use App\Models\Order;
use App\Models\OrderItem;
use App\Support\OrderPresenter;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class OrderController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(OrderFilterRequest $request): Response
    {
        $filters = $request->validated();

        $paginator = Order::query()
            ->with('user:id,name,email')
            ->when($filters['status'] ?? null, fn($query, $status) => $query->where('status', $status))
            ->when($filters['search'] ?? null, function ($query, $search) {
                // Everything inside this closure is wrapped in parentheses, so the ORs below can't escape and break the other filters (status, dates).
                $query->where(function ($q) use ($search) {
                    $q->whereHas('user', fn($user) => $user
                        ->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%"))
                        ->orWhere('shipping_name', 'like', "%{$search}%")
                        ->orWhere('shipping_phone', 'like', "%{$search}%");

                    // An order number: "ORD-000012", "ord12" or just "12" all find order 12.
                    // ?: and (\d+) capture the digits; 0* skips the leading zeros.
                    if (preg_match('/^(?:ord-?)?0*(\d+)$/i', trim($search), $match)) {
                        $q->orWhere('id', (int) $match[1]);
                    }
                });
            })
            ->when($filters['from'] ?? null, fn($query, $from) => $query->whereDate('created_at', '>=', $from))
            ->when($filters['to'] ?? null, fn($query, $to) => $query->whereDate('created_at', '<=', $to))
            ->latest('id')
            ->paginate(15)
            ->withQueryString();

        // How many pieces each order has, for the whole page in ONE query: [order_id => pieces]
        $pieces = OrderItem::query()
            ->whereIn('order_id', collect($paginator->items())->pluck('id'))
            ->groupBy('order_id')
            ->selectRaw('order_id, sum(quantity) as pieces')
            ->pluck('pieces', 'order_id');

        $orders = $paginator->through(fn(Order $order) => [
            'id' => $order->id,
            'number' => $order->number,
            'placed_at' => $order->created_at->toIso8601String(),
            'customer' => ['name' => $order->user->name, 'email' => $order->user->email],
            'pieces' => (int) ($pieces[$order->id] ?? 0),
            'payment' => [
                'method' => $order->payment_method->label(),
                'status' => $order->payment_status->label(),
                'paid' => $order->payment_status === PaymentStatus::Paid,
            ],
            'total' => (float) $order->total,
            'status' => ['value' => $order->status->value, 'label' => $order->status->label()],
        ]);

        // The numbers on the status tabs, in one query: [status => how many]
        $byStatus = Order::query()
            ->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        return Inertia::render('admin/orders/Index', [
            'orders' => $orders,
            'filters' => (object) $filters,
            'counts' => [
                'all' => (int) $byStatus->sum(),
                // One entry per status, with 0 for statuses nobody has: ['pending' => 3, 'processing' => 0, ...]
                ...collect(OrderStatus::cases())->mapWithKeys(fn(OrderStatus $status) => [
                    $status->value => (int) ($byStatus[$status->value] ?? 0),
                ])->all(),
            ],
        ]);
    }

    /**
     * Display the specified resource.
     */
    public function show(Order $order): Response
    {
        $order->load(['user:id,name,email', 'items', 'history']);

        return Inertia::render('admin/orders/Show', [
            // The same order data the customer sees (items, totals, address, timeline), plus who the customer is.
            'order'   => [
                ...OrderPresenter::detail($order),
                'customer' => ['name' => $order->user->name, 'email' => $order->user->email],
            ],
            // The buttons: only the statuses this order may move to RIGHT NOW. A delivered order gets none.
            'actions' => collect($order->status->allowedTransitions())
                ->map(fn(OrderStatus $to) => [
                    'value' => $to->value,
                    'label' => $to->actionLabel(),
                    'destructive' => $to === OrderStatus::Cancelled,
                ])
                ->values(),
        ]);
    }

    // The status buttons call this. ChangeOrderStatus does the real work: it checks the transition is allowed,restocks on cancel, marks cash-on-delivery as paid on delivery, grants the reward coupon AND sends the email.
    public function updateStatus(
        UpdateOrderStatusRequest $request,
        Order $order,
        ChangeOrderStatus $changeStatus
    ): RedirectResponse {
        // Keep the new status in a variable, because we need it twice: once for the action, once for the message.
        $to = $request->enum('status', OrderStatus::class);

        $updated = $changeStatus->handle($order, $to, $request->validated('note'));

        // A cancelled card order that still says "Paid" means the refund failed (see ChangeOrderStatus).
        if (
            $to === OrderStatus::Cancelled
            && $updated->payment_method === PaymentMethod::Stripe
            && $updated->payment_status === PaymentStatus::Paid
        ) {
            Inertia::flash('toast', [
                'type' => 'error',
                'message' => "Order {$order->number} was cancelled, but the Stripe refund failed. Refund it manually in the Stripe Dashboard.",
            ]);
        } else {
            Inertia::flash('toast', [
                'type' => 'success',
                'message' => "Order {$order->number} is now {$to->label()}.",
            ]);
        }

        return back();
    }
}
