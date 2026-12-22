<?php

use App\Models\Cart;
use Tests\Support\Store;

const DAY = 24; // hours

it('deletes guest carts nobody touched for 30 days, with their items', function () {
    $stale = Store::cart(null, 31 * DAY);

    $this->artisan('carts:prune')->assertSuccessful();

    expect(Cart::whereKey($stale->id)->exists())->toBeFalse()
        ->and($stale->items()->count())->toBe(0);
});

it('keeps recent guest carts', function () {
    $recent = Store::cart(null, 29 * DAY);

    $this->artisan('carts:prune')->assertSuccessful();

    expect(Cart::whereKey($recent->id)->exists())->toBeTrue();
});

it("deletes a customer's cart only after 90 days", function () {
    $user = Store::customer();
    $old = Store::cart($user, 91 * DAY);
    $other = Store::cart(Store::customer(), 60 * DAY);

    $this->artisan('carts:prune')->assertSuccessful();

    expect(Cart::whereKey($old->id)->exists())->toBeFalse()
        ->and(Cart::whereKey($other->id)->exists())->toBeTrue();
});

it('deletes old empty carts but keeps recent ones', function () {
    $oldEmpty = Store::cart(Store::customer(), 31 * DAY, withItem: false);
    $recentEmpty = Store::cart(Store::customer(), 5 * DAY, withItem: false);

    $this->artisan('carts:prune')->assertSuccessful();

    expect(Cart::whereKey($oldEmpty->id)->exists())->toBeFalse()
        ->and(Cart::whereKey($recentEmpty->id)->exists())->toBeTrue();
});

it('only counts in a dry run', function () {
    $stale = Store::cart(null, 40 * DAY);

    $this->artisan('carts:prune', ['--dry' => true])
        ->expectsOutput('Dry run: 1 cart(s) would be deleted.')
        ->assertSuccessful();

    expect(Cart::whereKey($stale->id)->exists())->toBeTrue();
});
