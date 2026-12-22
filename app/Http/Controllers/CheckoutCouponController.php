<?php

namespace App\Http\Controllers;

use App\Actions\ResolveCoupon;
use App\Http\Requests\ApplyCouponRequest;
use App\Support\CartManager;
use Illuminate\Http\RedirectResponse;

class CheckoutCouponController extends Controller
{
    /**
     * Store a newly created resource in storage.
     */
    public function store(
        ApplyCouponRequest $request,
        CartManager $cartManager,
        ResolveCoupon $resolveCoupon
    ): RedirectResponse {
        // Check the code against the CURRENT cart subtotal (for minimum-order rules). If it fails, the action throws and the message appears under the code input.
        $coupon = $resolveCoupon->handle(
            $request->validated('code'),
            $request->user(),
            $cartManager->summary()['subtotal'],
        );

        // Remember the choice in the session. Nothing is spent yet: the coupon is only used when the order is placed.
        session(['checkout_coupon' => $coupon->code]);

        return back();
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(): RedirectResponse
    {
        session()->forget('checkout_coupon');

        return back();
    }
}
