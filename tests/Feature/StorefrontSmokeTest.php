<?php

use App\Enums\OrderStatus;
use Tests\Support\Store;

it('opens the public pages', function () {
    $variant = Store::variant();

    foreach (['/', '/products', '/cart', '/login', '/register'] as $uri) {
        $this->get($uri)->assertOk();
    }

    $this->get(route('products.show', ['slug' => $variant->color->product->slug]))->assertOk();
});

it('sends guests to the login page for account pages', function () {
    foreach (['/checkout', '/orders', '/wishlist', '/account/addresses', '/account/coupons'] as $uri) {
        $this->get($uri)->assertRedirect(route('login'));
    }
});

it('opens the account pages for a logged-in customer', function () {
    $this->actingAs(Store::customer());

    foreach (['/orders', '/wishlist', '/account/addresses', '/account/coupons'] as $uri) {
        $this->get($uri)->assertOk();
    }
});

it('sends a customer with an empty cart away from checkout', function () {
    $this->actingAs(Store::customer())->get('/checkout')->assertRedirect(route('products.index'));
});

it("does not show a customer someone else's order", function () {
    $order = Store::order(Store::customer());

    $response = $this->actingAs(Store::customer())->get(route('orders.show', $order));

    expect($response->status())->toBeIn([403, 404]);
});

it("does not let a customer cancel someone else's order", function () {
    $order = Store::order(Store::customer());

    $response = $this->actingAs(Store::customer())->post(route('orders.cancel', $order));

    expect($response->status())->toBeIn([403, 404])
        ->and($order->fresh()->status)->toBe(OrderStatus::Pending);
});
