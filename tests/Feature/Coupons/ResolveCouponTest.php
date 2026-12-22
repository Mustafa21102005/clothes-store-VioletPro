<?php

use App\Actions\ResolveCoupon;
use App\Enums\OrderStatus;
use Tests\Support\Store;

// The action under test. A plain function instead of a "$this->..." property.
function couponResolver(): ResolveCoupon
{
    return app(ResolveCoupon::class);
}

it('accepts a code typed in lowercase with spaces around it', function () {
    $user = Store::customer();
    $coupon = Store::coupon(['code' => 'GIFT-ABC', 'user_id' => $user->id]);

    expect(couponResolver()->handle('  gift-abc ', $user, 100.0)->id)->toBe($coupon->id);
});

it('says "not valid" for a code that does not exist', function () {
    $message = Store::failure(fn() => couponResolver()->handle('NOPE', Store::customer(), 100.0));

    expect($message)->toBe('This code is not valid.');
});

it("gives the same answer for somebody else's coupon, so nobody can find out which codes exist", function () {
    $owner = Store::customer();
    $coupon = Store::coupon(['user_id' => $owner->id]);

    $message = Store::failure(fn() => couponResolver()->handle($coupon->code, Store::customer(), 100.0));

    expect($message)->toBe('This code is not valid.');
});

it('rejects a one-time coupon that was already used', function () {
    $user = Store::customer();
    $coupon = Store::coupon(['user_id' => $user->id, 'used_at' => now()]);

    expect(Store::failure(fn() => couponResolver()->handle($coupon->code, $user, 100.0)))
        ->toBe('This code has already been used.');
});

it('rejects an expired coupon', function () {
    $user = Store::customer();
    $coupon = Store::coupon(['user_id' => $user->id, 'expires_at' => now()->subMinute()]);

    expect(Store::failure(fn() => couponResolver()->handle($coupon->code, $user, 100.0)))
        ->toBe('This code has expired.');
});

it('rejects an order below the minimum', function () {
    $user = Store::customer();
    $coupon = Store::coupon(['user_id' => $user->id, 'min_subtotal' => 100]);

    expect(Store::failure(fn() => couponResolver()->handle($coupon->code, $user, 50.0)))
        ->toBe('This code needs an order of at least $100.00.');
});

it('puts the message under the key it is asked to', function () {
    $message = Store::failure(
        fn() => couponResolver()->handle('NOPE', Store::customer(), 100.0, errorKey: 'coupon'),
        key: 'coupon',
    );

    expect($message)->toBe('This code is not valid.');
});

it('lets any customer use a public promo code', function () {
    $coupon = Store::coupon(['source' => 'promo']);

    expect(couponResolver()->handle($coupon->code, Store::customer(), 100.0)->id)->toBe($coupon->id)
        ->and(couponResolver()->handle($coupon->code, Store::customer(), 100.0)->id)->toBe($coupon->id);
});

it('rejects a promo that reached its usage limit', function () {
    $coupon = Store::coupon(['source' => 'promo', 'max_uses' => 3, 'times_used' => 3]);

    expect(Store::failure(fn() => couponResolver()->handle($coupon->code, Store::customer(), 100.0)))
        ->toBe('This code has reached its usage limit.');
});

it('lets a customer use a once-per-customer promo only once', function () {
    $user = Store::customer();
    $coupon = Store::coupon(['source' => 'promo', 'once_per_customer' => true]);

    Store::order($user, ['coupon_id' => $coupon->id, 'coupon_code' => $coupon->code]);

    expect(Store::failure(fn() => couponResolver()->handle($coupon->code, $user, 100.0)))
        ->toBe('You have already used this code.')
        // ...but another customer still can
        ->and(couponResolver()->handle($coupon->code, Store::customer(), 100.0)->id)->toBe($coupon->id);
});

it("gives the use back when the customer's order was cancelled", function () {
    $user = Store::customer();
    $coupon = Store::coupon(['source' => 'promo', 'once_per_customer' => true]);

    Store::order($user, ['coupon_id' => $coupon->id, 'status' => OrderStatus::Cancelled]);

    expect(couponResolver()->handle($coupon->code, $user, 100.0)->id)->toBe($coupon->id);
});
