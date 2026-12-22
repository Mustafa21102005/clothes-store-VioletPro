<?php

use App\Models\Cart;
use Tests\Support\Store;

it('lets a guest add to a cart that is kept for their browser', function () {
    $variant = Store::variant(['stock' => 5]);

    $this->post(route('cart.items.store'), ['variant_id' => $variant->id, 'quantity' => 2])
        ->assertSessionHasNoErrors();

    $cart = Cart::sole();
    expect($cart->user_id)->toBeNull()
        ->and($cart->token)->not->toBeNull()
        ->and((int) $cart->items()->sum('quantity'))->toBe(2);
});

it('refuses hidden products and quantities above the stock', function () {
    $hidden = Store::variant([], ['is_active' => false]);
    $few = Store::variant(['stock' => 3]);

    $this->post(route('cart.items.store'), ['variant_id' => $hidden->id, 'quantity' => 1])
        ->assertSessionHasErrors('variant_id');
    $this->post(route('cart.items.store'), ['variant_id' => $few->id, 'quantity' => 4])
        ->assertSessionHasErrors('quantity');
    $this->post(route('cart.items.store'), ['variant_id' => $few->id, 'quantity' => 11])
        ->assertSessionHasErrors('quantity');
});

it('changes and removes lines in the own cart only', function () {
    $user = Store::customer();
    $cart = Store::cart($user, idleHours: 0, variant: Store::variant(['stock' => 3]));
    $item = $cart->items()->sole();

    $this->actingAs($user);
    $this->patch(route('cart.items.update', $item), ['quantity' => 3])->assertSessionHasNoErrors();
    expect($item->fresh()->quantity)->toBe(3);

    $this->patch(route('cart.items.update', $item), ['quantity' => 5])->assertSessionHasErrors('quantity');
    expect($item->fresh()->quantity)->toBe(3);

    $this->delete(route('cart.items.destroy', $item));
    expect($item->fresh())->toBeNull();
});

it("does not let anyone touch somebody else's cart line", function () {
    $item = Store::cart(Store::customer(), idleHours: 0)->items()->sole();

    foreach ([null, Store::customer()] as $visitor) { // a guest, then another customer
        if ($visitor) {
            $this->actingAs($visitor);
        }

        $this->patch(route('cart.items.update', $item), ['quantity' => 2])->assertNotFound();
        $this->delete(route('cart.items.destroy', $item))->assertNotFound();
    }

    expect($item->fresh()->quantity)->toBe(1);
});

it('moves the guest cart into the customer cart on login', function () {
    $user = Store::customer();
    $guest = Store::cart(null, idleHours: 0);

    $this->withSession(['cart_token' => $guest->token])
        ->post(route('login'), ['email' => $user->email, 'password' => 'password']);

    $this->assertAuthenticatedAs($user);
    expect(Cart::where('user_id', $user->id)->sole()->items()->count())->toBe(1)
        ->and(Cart::whereKey($guest->id)->exists())->toBeFalse();
});
