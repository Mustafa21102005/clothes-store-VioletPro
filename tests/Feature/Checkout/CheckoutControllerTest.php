<?php

use App\Actions\CreateStripeCheckoutSession;
use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Models\Address;
use App\Models\AddressCategory;
use App\Models\Order;
use App\Models\User;
use Illuminate\Support\Facades\Mail;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Store;

beforeEach(function () {
    Mail::fake();
    config(['store.shipping.flat_rate' => 5, 'store.shipping.free_over' => 75]);
});

function addressFor(User $user): Address
{
    $category = AddressCategory::forceCreate(['user_id' => $user->id, 'name' => 'Test Home']);

    return Address::forceCreate([
        'user_id' => $user->id,
        'address_category_id' => $category->id,
        'recipient_name' => 'Test Person',
        'phone' => '0501234567',
        'city' => 'Riyadh',
        'line' => 'Street 1',
    ]);
}

// A customer with two $50 shirts in the cart (stock 5) and a saved address.
function shopper(): array
{
    $user = Store::customer();
    $variant = Store::variant(['stock' => 5]);
    $cart = Store::cart($user, idleHours: 0, withItem: false);
    $cart->items()->create(['product_variant_id' => $variant->id, 'quantity' => 2]);

    return [$user, $variant, $cart, addressFor($user)];
}

it('shows the totals with the applied coupon', function () {
    [$user] = shopper();
    $coupon = Store::coupon(['user_id' => $user->id, 'percent' => 10]);

    $this->actingAs($user)
        ->withSession(['checkout_coupon' => $coupon->code])
        ->get(route('checkout.create'))
        ->assertInertia(fn(AssertableInertia $page) => $page
            ->component('checkout/Index')
            ->where('total', fn($total) => (float) $total === 90.0)
            ->where('coupon.code', $coupon->code));
});

it('places a cash on delivery order and opens the order page', function () {
    [$user, $variant, $cart, $address] = shopper();

    $response = $this->actingAs($user)->post(route('checkout.store'), [
        'address_id' => $address->id,
        'payment_method' => PaymentMethod::Cod->value,
    ]);

    $order = Order::sole();
    $response->assertRedirect(route('orders.show', ['order' => $order, 'placed' => 1]));
    expect($variant->fresh()->stock)->toBe(3)
        ->and($cart->items()->count())->toBe(0);
});

it('sends a card customer to Stripe', function () {
    [$user,,, $address] = shopper();
    $this->mock(CreateStripeCheckoutSession::class)
        ->shouldReceive('handle')->once()
        ->andReturn('https://checkout.stripe.test/pay');

    $this->actingAs($user)->post(route('checkout.store'), [
        'address_id' => $address->id,
        'payment_method' => PaymentMethod::Stripe->value,
    ])->assertRedirect('https://checkout.stripe.test/pay');

    expect(Order::sole()->status)->toBe(OrderStatus::Pending);
});

it('undoes the order when Stripe cannot be started', function () {
    [$user, $variant, $cart, $address] = shopper();
    $coupon = Store::coupon(['user_id' => $user->id, 'percent' => 10]);
    $this->mock(CreateStripeCheckoutSession::class)
        ->shouldReceive('handle')->once()
        ->andThrow(new RuntimeException('Stripe is down'));

    $this->actingAs($user)
        ->withSession(['checkout_coupon' => $coupon->code])
        ->post(route('checkout.store'), [
            'address_id' => $address->id,
            'payment_method' => PaymentMethod::Stripe->value,
        ])
        ->assertRedirect(route('cart.index'))
        ->assertSessionHas('checkout_coupon', $coupon->code);

    expect(Order::sole()->status)->toBe(OrderStatus::Cancelled)
        ->and($variant->fresh()->stock)->toBe(5)
        ->and((int) $cart->items()->sum('quantity'))->toBe(2)
        ->and($coupon->fresh()->used_at)->toBeNull();
    Mail::assertNothingQueued();
});

it("rejects somebody else's address", function () {
    [$user] = shopper();
    $other = addressFor(Store::customer());

    $this->actingAs($user)->post(route('checkout.store'), [
        'address_id' => $other->id,
        'payment_method' => PaymentMethod::Cod->value,
    ])->assertSessionHasErrors('address_id');

    expect(Order::count())->toBe(0);
});
