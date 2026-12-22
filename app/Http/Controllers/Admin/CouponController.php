<?php

namespace App\Http\Controllers\Admin;

use App\Actions\IssueCoupon;
use App\Enums\OrderStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\CouponFilterRequest;
use App\Http\Requests\Admin\FeaturePromoRequest;
use App\Http\Requests\Admin\SavePromoCouponRequest;
use App\Http\Requests\Admin\SendCouponRequest;
use App\Models\Coupon;
use App\Models\Order;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class CouponController extends Controller
{
    // "Used" in SQL: a one-time coupon with a used_at stamp, OR a promo that reached its max_uses.
    // Written once here, so the list filter and the tab counts can never disagree.
    private const USED_SQL = "(used_at is not null or (source = 'promo' and max_uses is not null and times_used >= max_uses))";

    /**
     * Display a listing of the resource.
     */
    public function index(CouponFilterRequest $request): Response
    {
        $filters = $request->validated();
        $now = now();

        $paginator = Coupon::query()
            ->with('user:id,name,email')
            ->when($filters['source'] ?? null, fn($query, $source) => $query->where('source', $source))
            // The three statuses are not a column: they are worked out from used_at, expires_at (and, for promos, the usage limit).
            ->when($filters['status'] ?? null, fn($query, $status) => match ($status) {
                'used' => $query->whereRaw(self::USED_SQL),
                'expired' => $query->whereRaw('not ' . self::USED_SQL)->whereNotNull('expires_at')->where('expires_at', '<', $now),
                'available' => $query->whereRaw('not ' . self::USED_SQL)
                    ->where(fn($q) => $q->whereNull('expires_at')->orWhere('expires_at', '>=', $now)),
            })
            ->when($filters['search'] ?? null, function ($query, $search) {
                // Wrapped in parentheses so the OR can't escape and break the other filters.
                $query->where(function ($q) use ($search) {
                    $q->where('code', 'like', "%{$search}%")
                        ->orWhereHas('user', fn($user) => $user
                            ->where('name', 'like', "%{$search}%")
                            ->orWhere('email', 'like', "%{$search}%"));
                });
            })
            ->latest('id')
            ->paginate(15)
            ->withQueryString();

        // For the PROMO codes on this page: how much they discounted and how much the orders that used them came to.
        // One grouped query (not one per coupon). Cancelled orders don't count, they gave their use back.
        $promoIds = $paginator->getCollection()->filter(fn(Coupon $c) => $c->isPromo())->pluck('id');

        $results = Order::query()
            ->whereIn('coupon_id', $promoIds)
            ->where('status', '!=', OrderStatus::Cancelled->value)
            ->selectRaw('coupon_id, sum(discount_total) as saved, sum(total) as sales')
            ->groupBy('coupon_id')
            ->get()
            ->keyBy('coupon_id');

        $coupons = $paginator->through(fn(Coupon $coupon) => [
            'id' => $coupon->id,
            'code' => $coupon->code,
            'source' => $coupon->source,
            'customer' => $coupon->user ? ['name' => $coupon->user->name, 'email' => $coupon->user->email] : null,
            'percent' => $coupon->percent,
            'max_discount' => $coupon->max_discount !== null ? (float) $coupon->max_discount : null,
            'min_subtotal' => (float) $coupon->min_subtotal,
            'expires_at' => $coupon->expires_at?->toIso8601String(),
            'used_at' => $coupon->used_at?->toIso8601String(),
            'created_at' => $coupon->created_at->toIso8601String(),
            'status' => $this->statusOf($coupon),
            // Promo codes only (the other kinds send zeros and nulls):
            'max_uses' => $coupon->max_uses,
            'times_used' => $coupon->times_used,
            'once_per_customer' => $coupon->once_per_customer,
            'is_featured' => $coupon->is_featured,
            'banner_title' => $coupon->banner_title,
            'banner_text' => $coupon->banner_text,
            'saved' => (float) ($results->get($coupon->id)->saved ?? 0),
            'sales' => (float) ($results->get($coupon->id)->sales ?? 0),
        ]);

        // The numbers on the tabs, in ONE query. The sums count the rows where the condition is true (1) or not (0).
        $totals = Coupon::query()
            ->selectRaw(
                'count(*) as total, sum(' . self::USED_SQL . ') as used, sum(not ' . self::USED_SQL . ' and expires_at is not null and expires_at < ?) as expired',
                [$now]
            )
            ->first();

        $used = (int) $totals->used;
        $expired = (int) $totals->expired;

        return Inertia::render('admin/coupons/Index', [
            'coupons' => $coupons,
            'filters' => (object) $filters,
            'counts' => [
                'all' => (int) $totals->total,
                'available' => (int) $totals->total - $used - $expired,
                'used' => $used,
                'expired' => $expired,
            ],
        ]);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(SendCouponRequest $request, IssueCoupon $issueCoupon): RedirectResponse
    {
        $data = $request->validated();

        $customer = User::findOrFail($data['user_id']);

        $coupon = $issueCoupon->handle(
            $customer,
            (int) $data['percent'],
            'admin',
            isset($data['max_discount']) ? (float) $data['max_discount'] : null,
            (float) ($data['min_subtotal'] ?? 0),
            (int) $data['days'],
            code: $data['code'] ?? null, // a NAMED argument: it goes to $code and skips $earnedFromOrderId
        );

        return back()->with('success', "Coupon {$coupon->code} was sent to {$customer->email}.");
    }

    // Create a PUBLIC promo code: no owner, no email, usable by anyone, as many times as the limits allow.
    public function storePromo(SavePromoCouponRequest $request): RedirectResponse
    {
        $data = $request->validated();

        $coupon = Coupon::create([
            'code' => $data['code'], // already in capitals (see the request's prepareForValidation)
            'user_id' => null, // nobody owns it
            'source' => 'promo',
            'percent' => (int) $data['percent'],
            'max_discount' => isset($data['max_discount']) ? (float) $data['max_discount'] : null,
            'min_subtotal' => (float) ($data['min_subtotal'] ?? 0),
            // The admin picks a DATE, and the code works until the END of that day.
            'expires_at' => ! empty($data['expires_at']) ? Carbon::parse($data['expires_at'])->endOfDay() : null,
            'max_uses' => isset($data['max_uses']) ? (int) $data['max_uses'] : null,
            'once_per_customer' => (bool) $data['once_per_customer'],
        ]);

        return back()->with('success', "Promo code {$coupon->code} is live.");
    }

    // Stop a promo code from today on, without deleting it (its orders keep pointing to it).
    public function end(Coupon $coupon): RedirectResponse
    {
        if (! $coupon->isPromo()) {
            throw ValidationException::withMessages(['coupon' => 'Only promo codes can be ended.']);
        }

        $coupon->update(['expires_at' => now(), 'is_featured' => false]);

        return back()->with('success', "{$coupon->code} has ended. Orders that already used it keep their discount.");
    }

    // Choose which promo code the home page banner shows, and (optionally) its headline and text.
    public function feature(FeaturePromoRequest $request, Coupon $coupon): RedirectResponse
    {
        if (! $coupon->isPromo()) {
            throw ValidationException::withMessages(['coupon' => 'Only promo codes can be shown on the home page.']);
        }

        $data = $request->validated();

        // Taking it OFF the home page.
        if (! $data['is_featured']) {
            $coupon->update(['is_featured' => false]);

            Inertia::flash('toast', ['type' => 'success', 'message' => "{$coupon->code} is no longer on the home page."]);

            return back();
        }

        // A code that has ended or is used up would be advertised and then rejected at checkout, so it can't be featured.
        if (! $coupon->isLive()) {
            throw ValidationException::withMessages([
                'coupon' => 'This code has ended or is used up, so it cannot be shown on the home page.',
            ]);
        }

        // A transaction: both changes happen together or not at all, so there is never "two featured" or "none featured".
        DB::transaction(function () use ($coupon, $data) {
            // Only ONE banner at a time: switch off every other featured code first.
            Coupon::query()->where('is_featured', true)->whereKeyNot($coupon->id)->update(['is_featured' => false]);

            $coupon->update([
                'is_featured' => true,
                'banner_title' => $data['banner_title'] ?? null,
                'banner_text' => $data['banner_text'] ?? null,
            ]);
        });

        Inertia::flash('toast', ['type' => 'success', 'message' => "{$coupon->code} is now on the home page."]);

        return back();
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Coupon $coupon): RedirectResponse
    {
        // A used coupon is part of the store's history (orders point to it), so it is kept.
        if ($coupon->used_at !== null) {
            throw ValidationException::withMessages(['coupon' => 'Used coupons are kept for the records.']);
        }

        // A promo has no used_at, so look at its orders instead: once anyone has used it, it stays (use "End" to stop it).
        if ($coupon->isPromo() && ($coupon->times_used > 0 || $coupon->orders()->exists())) {
            throw ValidationException::withMessages([
                'coupon' => 'This code has been used, so it is kept for the records. End it instead.',
            ]);
        }

        $coupon->delete();

        return back()->with('success', "Coupon {$coupon->code} was deleted.");
    }

    // The search box in the "send a coupon" form: returns matching customers as JSON (not an Inertia page).
    public function customers(Request $request): JsonResponse
    {
        $term = trim((string) $request->query('q'));

        if (mb_strlen($term) < 2) {
            return response()->json([]); // don't search on a single letter
        }

        return response()->json(
            User::query()
                ->where('is_admin', false)
                ->where(fn($query) => $query->where('name', 'like', "%{$term}%")->orWhere('email', 'like', "%{$term}%"))
                ->orderBy('name')
                ->limit(8)
                ->get(['id', 'name', 'email'])
        );
    }

    private function statusOf(Coupon $coupon): string
    {
        // Used: a spent one-time coupon, or a promo that reached its limit.
        if ($coupon->used_at !== null || $coupon->isExhausted()) {
            return 'used';
        }

        return $coupon->expires_at?->isPast() ? 'expired' : 'available';
    }
}
