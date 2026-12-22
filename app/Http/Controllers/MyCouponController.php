<?php

namespace App\Http\Controllers;

use App\Models\Coupon;
use App\Models\CouponTier;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class MyCouponController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request): Response
    {
        $coupons = Coupon::query()
            ->where('user_id', $request->user()->id)
            ->where('source', '!=', 'promo')
            ->get()
            ->map(function (Coupon $coupon) {
                $status = match (true) {
                    $coupon->used_at !== null => 'used',
                    (bool) $coupon->expires_at?->isPast() => 'expired',
                    default => 'available',
                };

                return [
                    'id' => $coupon->id,
                    'code' => $coupon->code,
                    'source' => $coupon->source,
                    'percent' => $coupon->percent,
                    'max_discount' => $coupon->max_discount !== null ? (float) $coupon->max_discount : null,
                    'min_subtotal' => (float) $coupon->min_subtotal,
                    'expires_at' => $coupon->expires_at?->toIso8601String(),
                    'used_at' => $coupon->used_at?->toIso8601String(),
                    'status' => $status,
                    // Sorting: usable ones first (the one expiring soonest on top), then used, then expired (newest first).
                    'rank' => ['available' => 0, 'used' => 1, 'expired' => 2][$status],
                    'sort' => $status === 'available' ? ($coupon->expires_at?->timestamp ?? PHP_INT_MAX) : -$coupon->id,
                ];
            })
            ->sort(fn($a, $b) => [$a['rank'], $a['sort']] <=> [$b['rank'], $b['sort']])
            ->map(fn(array $coupon) => collect($coupon)->except(['rank', 'sort'])->all())
            ->values();

        return Inertia::render('coupons/Index', [
            'coupons' => $coupons,
            // "How rewards work": the same tiers the homepage banner shows.
            'tiers' => CouponTier::orderBy('min_subtotal')->get()->map(fn(CouponTier $tier) => [
                'min' => (float) $tier->min_subtotal,
                'percent' => $tier->percent,
            ])->values(),
            'valid_days' => (int) config('store.coupons.valid_days'),
        ]);
    }
}
