<?php

use App\Models\Cart;
use App\Support\CartManager;
use Tests\Support\Store;

function manager(): CartManager
{
    return app(CartManager::class);
}

it('limits one item to 10', function () {
    $this->actingAs(Store::customer());
    $variant = Store::variant(['stock' => 20]);
    $cart = manager();

    $cart->add($variant, 10);

    expect(Store::failure(fn() => $cart->add($variant, 1), 'quantity'))
        ->toBe('You already have 10 in your cart. You can order at most 10 of one item.')
        ->and($cart->count())->toBe(10);
});

it('never adds more than the stock', function () {
    $this->actingAs(Store::customer());
    $variant = Store::variant(['stock' => 3]);

    expect(Store::failure(fn() => manager()->add($variant, 4), 'quantity'))->toBe('Only 3 left in stock.');
});

it('refuses sold out and hidden products', function () {
    $soldOut = Store::variant(['stock' => 0]);
    $hidden = Store::variant([], ['is_active' => false]);

    expect(Store::failure(fn() => manager()->add($soldOut, 1), 'quantity'))->not->toBeNull()
        ->and(Store::failure(fn() => manager()->add($hidden, 1), 'variant_id'))->not->toBeNull()
        ->and(Cart::count())->toBe(0);
});

it('merges a guest cart into the customer cart and respects the limit', function () {
    $user = Store::customer();
    $shared = Store::variant(['stock' => 20]);
    $guestOnly = Store::variant();
    $soldOut = Store::variant(['stock' => 0]);

    $userCart = Store::cart($user, idleHours: 0, withItem: false);
    $userCart->items()->create(['product_variant_id' => $shared->id, 'quantity' => 5]);

    $guest = Store::cart(null, idleHours: 0, withItem: false);
    foreach ([[$shared, 8], [$guestOnly, 2], [$soldOut, 1]] as [$variant, $quantity]) {
        $guest->items()->create(['product_variant_id' => $variant->id, 'quantity' => $quantity]);
    }
    session(['cart_token' => $guest->token]);

    manager()->mergeGuestCart($user);

    expect($userCart->items()->pluck('quantity', 'product_variant_id')->all())
        ->toEqual([$shared->id => 10, $guestOnly->id => 2])
        ->and(Cart::whereKey($guest->id)->exists())->toBeFalse()
        ->and(session('cart_token'))->toBeNull();
});
