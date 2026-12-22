<?php

namespace App\Http\Middleware;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\SiteSetting;
use App\Support\CartManager;
use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that's loaded on the first page visit.
     *
     * @see https://inertiajs.com/server-side-setup#root-template
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determines the current asset version.
     *
     * @see https://inertiajs.com/asset-versioning
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @see https://inertiajs.com/shared-data
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        return [
            ...parent::share($request),
            'name' => config('app.name'),
            'auth' => [
                'user' => $request->user(),
            ],
            'sidebarOpen' => ! $request->hasCookie('sidebar_state') || $request->cookie('sidebar_state') === 'true',
            'cart' => fn() => ['count' => app(CartManager::class)->count()],
            // The ids of the products this user saved. Guests get an empty list.
            // visible() keeps the count honest: a product hidden by the season switch doesn't count and doesn't show.
            'wishlist' => fn() => [
                'ids' => $request->user()
                    ? $request->user()->wishlist()->visible()->pluck('products.id')->values()
                    : [],
            ],
            'flash' => fn() => [
                'success' => $request->session()->get('success'),
                'error' => $request->session()->get('error'),
            ],
            // Admins only: how many orders wait for action, shown as a badge on the Orders menu item.
            'admin' => fn() => $request->user()?->is_admin
                ? ['pending_orders' => Order::where('status', OrderStatus::Pending)->count()]
                : null,
            // The footer's contact details, available on every page. fn () => makes it lazy.
            'site' => fn() => ['contact' => SiteSetting::forStore()['contact']],
        ];
    }
}
