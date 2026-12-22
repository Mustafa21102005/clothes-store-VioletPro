<?php

namespace App\Support;

class Pricing
{
    // One rule for shipping, used by the checkout page AND by the order placement, so they can never disagree.
    public static function shipping(float $subtotal): float
    {
        return $subtotal >= (float) config('store.shipping.free_over')
            ? 0.0
            : (float) config('store.shipping.flat_rate');
    }
}
