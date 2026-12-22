<?php

namespace App\Actions;

use App\Models\Coupon;
use App\Models\CouponTier;
use App\Models\Order;

class GrantOrderReward
{
    public function __construct(private IssueCoupon $issueCoupon) {}

    public function handle(Order $order): ?Coupon
    {
        // Already rewarded? Do nothing. (The unique column in the database backs this up.)
        if (Coupon::where('earned_from_order_id', $order->id)->exists()) {
            return null;
        }

        // What the customer really spent on items: the subtotal minus any discount, without shipping.
        $amount = (float) $order->subtotal - (float) $order->discount_total;

        // The best tier they reached: the highest minimum that is still at or below the amount.
        $tier = CouponTier::query()
            ->where('min_subtotal', '<=', $amount)
            ->orderByDesc('min_subtotal')
            ->first();

        if (! $tier) {
            return null; // spent too little for any reward
        }

        return $this->issueCoupon->handle(
            $order->user,
            $tier->percent,
            'auto',
            $tier->max_discount !== null ? (float) $tier->max_discount : null,
            earnedFromOrderId: $order->id, // a named argument lets us skip the two defaults in between
        );
    }
}
