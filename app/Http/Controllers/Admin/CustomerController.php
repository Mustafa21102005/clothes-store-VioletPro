<?php

namespace App\Http\Controllers\Admin;

use App\Enums\OrderStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\CustomerFilterRequest;
use App\Models\Coupon;
use App\Models\Order;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class CustomerController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(CustomerFilterRequest $request): Response
    {
        $filters = $request->validated();
        $cancelled = OrderStatus::Cancelled->value;

        // ONE grouped query: for every customer, how many orders, how much they ordered (cancelled orders do not count) and when they last ordered. We join it below, so we can SORT by these numbers and still paginate.
        // The column names start with "s_" so they can never clash with the aliases we select further down.
        $orderStats = DB::table('orders')
            ->selectRaw(
                'user_id, count(*) as s_orders,
                 coalesce(sum(case when status <> ? then total else 0 end), 0) as s_spent,
                 max(created_at) as s_last',
                [$cancelled],
            )
            ->groupBy('user_id');

        $query = User::query()
            ->where('users.is_admin', false) // customers only
            // leftJoin: a customer with no orders still appears (their stats are just empty).
            ->leftJoinSub($orderStats, 'order_stats', 'order_stats.user_id', '=', 'users.id')
            ->select('users.*')
            // coalesce(x, 0) turns "no orders" (NULL) into 0
            ->selectRaw('coalesce(order_stats.s_orders, 0) as orders_count')
            ->selectRaw('coalesce(order_stats.s_spent, 0) as total_spent')
            ->addSelect('order_stats.s_last as last_order_at')
            ->when($filters['search'] ?? null, function ($query, $search) {
                // Wrapped in parentheses so the ORs can't escape and break the other filters.
                $query->where(function ($q) use ($search) {
                    $q->where('users.name', 'like', "%{$search}%")
                        ->orWhere('users.email', 'like', "%{$search}%")
                        ->orWhere('users.phone', 'like', "%{$search}%");
                });
            })
            ->when(($filters['orders'] ?? null) === 'with', fn($query) => $query->whereNotNull('order_stats.user_id'))
            ->when(($filters['orders'] ?? null) === 'none', fn($query) => $query->whereNull('order_stats.user_id'));

        // The sort order. match returns the line that fits; the default is "newest".
        match ($filters['sort'] ?? 'newest') {
            'oldest' => $query->orderBy('users.created_at'),
            'name' => $query->orderBy('users.name'),
            'orders' => $query->orderByDesc('orders_count')->orderBy('users.name'),
            'spent' => $query->orderByDesc('total_spent')->orderBy('users.name'),
            default => $query->orderByDesc('users.created_at'),
        };

        $customers = $query
            ->paginate(15)
            ->withQueryString() // keeps the filters in the Next/Previous links
            ->through(fn(User $user) => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'phone' => $user->phone,
                'orders_count' => (int) $user->orders_count,
                'total_spent' => (float) $user->total_spent,
                'last_order_at' => $user->last_order_at
                    ? Carbon::parse($user->last_order_at)->toIso8601String()
                    : null,
                'joined_at' => $user->created_at->toIso8601String(),
            ]);

        return Inertia::render('admin/customers/Index', [
            'customers' => $customers,
            'filters' => (object) $filters,
            // The three numbers at the top, over ALL customers (not just this page or this search).
            'stats' => [
                'total' => User::where('is_admin', false)->count(),
                'new_30' => User::where('is_admin', false)->where('created_at', '>=', now()->subDays(30))->count(),
                'buyers' => User::where('is_admin', false)->whereHas('orders')->count(),
            ],
        ]);
    }

    /**
     * Display the specified resource.
     */
    public function show(User $user): Response
    {
        $cancelled = OrderStatus::Cancelled->value;

        // The same idea as above, but for this one customer.
        $totals = DB::table('orders')
            ->where('user_id', $user->id)
            ->selectRaw(
                'count(*) as orders_count,
                 coalesce(sum(case when status <> ? then total else 0 end), 0) as total_spent,
                 coalesce(sum(case when status <> ? then 1 else 0 end), 0) as counted_orders,
                 max(created_at) as last_order_at',
                [$cancelled, $cancelled],
            )
            ->first();

        $counted = (int) $totals->counted_orders;
        $spent = (float) $totals->total_spent;

        // Only the 25 latest orders are listed, so a customer with hundreds can't make the page heavy.
        $orders = Order::query()
            ->where('user_id', $user->id)
            ->latest('id')
            ->limit(25)
            ->get()
            ->map(fn(Order $order) => [
                'id' => $order->id,
                'number' => $order->number,
                'placed_at' => $order->created_at->toIso8601String(),
                'status' => ['value' => $order->status->value, 'label' => $order->status->label()],
                'payment' => [
                    'method' => $order->payment_method->label(),
                    'status' => $order->payment_status->label(),
                ],
                'total' => (float) $order->total,
            ])
            ->values();

        $addresses = $user->addresses()->with('category')->get()->map(fn($address) => [
            'id' => $address->id,
            'label' => $address->category->name,
            'line' => $address->line,
            'district' => $address->district,
            'city' => $address->city,
            'postal_code' => $address->postal_code,
            'phone' => $address->phone,
            'is_default' => (bool) $address->is_default,
        ])->values();

        // The coupons that belong to this customer (rewards and gifts). Shared promo codes have no owner.
        $coupons = Coupon::query()
            ->where('user_id', $user->id)
            ->latest('id')
            ->get()
            ->map(fn(Coupon $coupon) => [
                'id' => $coupon->id,
                'code' => $coupon->code,
                'percent' => $coupon->percent,
                'source' => $coupon->source,
                'status' => $coupon->used_at
                    ? 'used'
                    : ($coupon->expires_at && $coupon->expires_at->isPast() ? 'expired' : 'available'),
                'expires_at' => $coupon->expires_at?->toIso8601String(),
            ])
            ->values();

        return Inertia::render('admin/customers/Show', [
            'customer' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'phone' => $user->phone,
                'is_admin' => (bool) $user->is_admin,
                'verified' => $user->email_verified_at !== null,
                'joined_at' => $user->created_at->toIso8601String(),
                // true when the customer clicked "Unsubscribe" in an abandoned-cart email
                'cart_reminders_off' => $user->cart_reminders_opted_out_at !== null,
            ],
            'summary' => [
                'orders_count' => (int) $totals->orders_count,
                'total_spent' => $spent,
                'average_order' => $counted > 0 ? round($spent / $counted, 2) : 0.0,
                'last_order_at' => $totals->last_order_at
                    ? Carbon::parse($totals->last_order_at)->toIso8601String()
                    : null,
                'reviews_count' => DB::table('reviews')->where('user_id', $user->id)->count(),
                'wishlist_count' => DB::table('wishlist_items')->where('user_id', $user->id)->count(),
            ],
            'orders' => $orders,
            'addresses' => $addresses,
            'coupons' => $coupons,
        ]);
    }
}
