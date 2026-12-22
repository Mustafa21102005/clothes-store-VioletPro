<?php

namespace App\Actions;

use App\Mail\CouponIssued;
use App\Models\Coupon;
use App\Models\User;
use Illuminate\Support\Facades\Mail;

class IssueCoupon
{
    public function handle(
        User $user,
        int $percent,
        string $source, // 'auto' or 'admin'
        ?float $maxDiscount = null,
        float $minSubtotal = 0,
        ?int $days = null,
        ?int $earnedFromOrderId = null,
        ?string $code = null, // the admin's own code. Left empty, we generate one (rewards always do)
    ): Coupon {
        $days ??= (int) config('store.coupons.valid_days');

        $coupon = Coupon::create([
            // "??" uses the admin's code when there is one, and only otherwise generates THANKS-... or GIFT-...
            'code' => $code ?? Coupon::generateCode($source === 'auto' ? 'THANKS' : 'GIFT'),
            'user_id' => $user->id,
            'source' => $source,
            'percent' => $percent,
            'max_discount' => $maxDiscount,
            'min_subtotal' => $minSubtotal,
            'expires_at' => now()->addDays($days),
            'earned_from_order_id' => $earnedFromOrderId,
        ]);

        Mail::to($user)->queue(new CouponIssued($coupon));

        return $coupon;
    }
}
