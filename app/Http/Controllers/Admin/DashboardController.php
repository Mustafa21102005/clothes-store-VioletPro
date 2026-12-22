<?php

namespace App\Http\Controllers\Admin;

use App\Enums\OrderStatus;
use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\ProductVariant;
use App\Models\User;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(): Response
    {
        $startOfToday = now()->startOfDay(); // today at 00:00
        $startOfMonth = now()->startOfMonth(); // the 1st of this month at 00:00

        $cancelled = OrderStatus::Cancelled->value;

        $recentOrders = Order::query()
            ->with('user:id,name')
            ->latest('id')
            ->limit(8)
            ->get()
            ->map(fn(Order $order) => [
                'id' => $order->id,
                'number' => $order->number,
                'customer' => $order->user->name,
                'total' => (float) $order->total,
                'status' => ['value' => $order->status->value, 'label' => $order->status->label()],
                'placed_at' => $order->created_at->toIso8601String(),
            ]);

        // Best sellers of the last 30 days, ignoring cancelled orders. sum(quantity) counts PIECES sold.
        $topProducts = OrderItem::query()
            ->selectRaw('product_name, sum(quantity) as sold')
            ->whereHas('order', fn($query) => $query
                ->where('status', '!=', $cancelled)
                ->where('created_at', '>=', now()->subDays(30)))
            ->groupBy('product_id', 'product_name')
            ->orderByDesc('sold')
            ->limit(5)
            ->get()
            ->map(fn($row) => ['name' => $row->product_name, 'sold' => (int) $row->sold]);

        // Variants that are running out, with the product they belong to. A deleted product loads as null: skip those.
        $lowStock = ProductVariant::query()
            ->with('color.product')
            ->where('stock', '<=', 3)
            ->orderBy('stock')
            ->orderBy('id')
            ->limit(6)
            ->get()
            ->filter(fn(ProductVariant $variant) => $variant->color->product !== null)
            ->map(fn(ProductVariant $variant) => [
                'id' => $variant->id,
                'product' => $variant->color->product->name,
                'color' => $variant->color->name,
                'size' => $variant->size,
                'stock' => $variant->stock,
            ])
            ->values();

        return Inertia::render('admin/Dashboard', [
            'stats' => [
                'orders_today' => Order::where('created_at', '>=', $startOfToday)->count(),
                'pending' => Order::where('status', OrderStatus::Pending->value)->count(),
                'sales_month' => (float) Order::where('created_at', '>=', $startOfMonth)
                    ->where('status', '!=', $cancelled)->sum('total'),
                'customers' => User::where('is_admin', false)->count(),
                'low_stock' => ProductVariant::whereBetween('stock', [1, 3])->count(),
                'out_of_stock' => ProductVariant::where('stock', 0)->count(),
            ],
            'recent_orders' => $recentOrders,
            'top_products' => $topProducts,
            'low_stock' => $lowStock,
        ]);
    }
}
