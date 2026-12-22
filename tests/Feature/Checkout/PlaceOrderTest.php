<?php

use App\Actions\PlaceOrder;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Mail\OrderPlaced;
use App\Models\Address;
use App\Models\Cart;
use App\Models\Order;
use App\Models\ProductVariant;
use App\Models\User;
use App\Support\Pricing;
use Illuminate\Support\Facades\Mail;
use Tests\Support\Store;

beforeEach(function () {
    Mail::fake();
    config(['store.shipping.flat_rate' => 5, 'store.shipping.free_over' => 75]);
});

// $lines = [[variant, quantity], ...]
function cartWith(User $user, array $lines): Cart
{
    $cart = Store::cart($user, idleHours: 0, withItem: false);

    foreach ($lines as [$variant, $quantity]) {
        $cart->items()->create(['product_variant_id' => $variant->id, 'quantity' => $quantity]);
    }

    return $cart;
}

// PlaceOrder only copies the address fields, so it doesn't need to be saved.
function place(User $user, Cart $cart, ?string $coupon = null, PaymentMethod $method = PaymentMethod::Cod): Order
{
    $address = (new Address)->forceFill([
        'recipient_name' => 'Test Person',
        'phone' => '0501234567',
        'city' => 'Riyadh',
        'line' => 'Street 1',
    ])->setRelation('category', (object) ['name' => 'Home']);

    return app(PlaceOrder::class)->handle($user, $cart, $address, $method, null, $coupon);
}

it('saves the order, takes the stock and empties the cart', function () {
    $user = Store::customer();
    $variant = Store::variant(['stock' => 5]);
    $cart = cartWith($user, [[$variant, 2]]);

    $order = place($user, $cart);

    expect((float) $order->subtotal)->toBe(100.0)
        ->and((float) $order->total)->toBe(100.0)
        ->and($order->items)->toHaveCount(1)
        ->and($variant->fresh()->stock)->toBe(3)
        ->and($cart->items()->count())->toBe(0);
    Mail::assertQueued(OrderPlaced::class, 1);
});

it('uses the variant price first, then the sale price', function () {
    $user = Store::customer();
    $sale = Store::variant([], ['discount_price' => 30]);
    $own = Store::variant(['price' => 20], ['discount_price' => 30]);

    $order = place($user, cartWith($user, [[$sale, 1], [$own, 1]]));

    expect((float) $order->subtotal)->toBe(50.0)
        ->and((float) $order->shipping_total)->toBe(5.0)
        ->and((float) $order->total)->toBe(55.0);
});

it('ships for free from exactly the threshold', function () {
    expect(Pricing::shipping(74.99))->toBe(5.0)
        ->and(Pricing::shipping(75))->toBe(0.0);
});

it('refuses an empty cart', function () {
    $user = Store::customer();
    $cart = cartWith($user, []);

    expect(Store::failure(fn() => place($user, $cart), 'cart'))->toBe('Your cart is empty.')
        ->and(Order::count())->toBe(0);
});

it('changes nothing when one line cannot be bought', function (Closure $makeBad) {
    $user = Store::customer();
    $good = Store::variant(['stock' => 5]);
    $bad = $makeBad();
    $cart = cartWith($user, [[$good, 2], [$bad, 2]]);

    expect(Store::failure(fn() => place($user, $cart), 'cart'))->not->toBeNull()
        ->and(Order::count())->toBe(0)
        ->and($good->fresh()->stock)->toBe(5) // the first line's decrement was rolled back
        ->and($cart->items()->count())->toBe(2);
    Mail::assertNothingQueued();
})->with([
    'not enough stock' => [fn(): ProductVariant => Store::variant(['stock' => 1])],
    'hidden product' => [fn(): ProductVariant => Store::variant([], ['is_active' => false])],
]);

it('applies a one-time coupon and marks it used', function () {
    $user = Store::customer();
    $coupon = Store::coupon(['user_id' => $user->id, 'percent' => 10]);

    $order = place($user, cartWith($user, [[Store::variant(), 2]]), $coupon->code);

    expect((float) $order->discount_total)->toBe(10.0)
        ->and((float) $order->total)->toBe(90.0)
        ->and($order->coupon_code)->toBe($coupon->code)
        ->and($coupon->fresh()->used_at)->not->toBeNull();
});

it('leaves a card order unpaid and sends no confirmation yet', function () {
    $user = Store::customer();

    $order = place($user, cartWith($user, [[Store::variant(), 1]]), method: PaymentMethod::Stripe);

    expect($order->payment_status)->toBe(PaymentStatus::Unpaid);
    Mail::assertNothingQueued();
});
