<?php

use App\Models\Coupon;
use Tests\Support\Store;

it('works out a percentage discount', function () {
    expect(Store::coupon(['percent' => 10])->discountFor(200.0))->toBe(20.0);
});

it('never discounts more than the maximum discount', function () {
    $coupon = Store::coupon(['percent' => 50, 'max_discount' => 30]);

    expect($coupon->discountFor(200.0))->toBe(30.0);
});

it('never discounts more than the subtotal itself', function () {
    expect(Store::coupon(['percent' => 100])->discountFor(40.0))->toBe(40.0);
});

it('knows which coupons are public promo codes', function () {
    expect(Store::coupon(['source' => 'promo'])->isPromo())->toBeTrue()
        ->and(Store::coupon(['source' => 'admin'])->isPromo())->toBeFalse();
});

it('says a promo is used up only when it reached its limit', function () {
    expect(Store::coupon(['source' => 'promo', 'max_uses' => 2, 'times_used' => 2])->isExhausted())->toBeTrue()
        ->and(Store::coupon(['source' => 'promo', 'max_uses' => 2, 'times_used' => 1])->isExhausted())->toBeFalse()
        ->and(Store::coupon(['source' => 'promo', 'max_uses' => null, 'times_used' => 500])->isExhausted())->toBeFalse()
        ->and(Store::coupon(['source' => 'admin', 'max_uses' => 1, 'times_used' => 5])->isExhausted())->toBeFalse();
});

it('is live only while a promo is not expired and not used up', function () {
    expect(Store::coupon(['source' => 'promo'])->isLive())->toBeTrue()
        ->and(Store::coupon(['source' => 'promo', 'expires_at' => now()->addDay()])->isLive())->toBeTrue()
        ->and(Store::coupon(['source' => 'promo', 'expires_at' => now()->subDay()])->isLive())->toBeFalse()
        ->and(Store::coupon(['source' => 'promo', 'max_uses' => 1, 'times_used' => 1])->isLive())->toBeFalse()
        ->and(Store::coupon(['source' => 'admin'])->isLive())->toBeFalse();
});

it('suggests only the personal coupons a customer can use today', function () {
    $me = Store::customer();
    $other = Store::customer();

    $usable = Store::coupon(['user_id' => $me->id]);
    Store::coupon(['user_id' => $other->id]); // somebody else's
    Store::coupon(['user_id' => $me->id, 'used_at' => now()]); // already used
    Store::coupon(['user_id' => $me->id, 'expires_at' => now()->subDay()]); // expired
    Store::coupon(['source' => 'promo']); // public codes are typed in, never suggested

    expect(Coupon::usableBy($me)->pluck('id')->all())->toBe([$usable->id]);
});

it('generates unique codes with the given prefix', function () {
    $codes = collect(range(1, 20))->map(fn() => Coupon::generateCode('GIFT'));

    expect($codes->unique())->toHaveCount(20)
        ->and($codes->every(fn($code) => str_starts_with($code, 'GIFT-')))->toBeTrue();
});
