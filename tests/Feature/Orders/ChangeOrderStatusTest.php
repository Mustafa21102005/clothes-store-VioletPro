<?php

use App\Actions\ChangeOrderStatus;
use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Mail\CouponIssued;
use App\Mail\OrderStatusChanged;
use App\Models\Coupon;
use App\Models\CouponTier;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\ValidationException;
use Tests\Support\Store;

beforeEach(function () {
    Mail::fake(); // nothing is really sent: we only check what would have been
    config(['services.stripe.secret' => 'sk_test_dummy']); // the action builds a Stripe client when cancelling card orders
});

// The action under test. A plain function instead of a "$this->..." property.
function changeStatus(): ChangeOrderStatus
{
    return app(ChangeOrderStatus::class);
}

it('moves an order forward, writes the timeline and emails the customer', function () {
    $user = Store::customer();
    $order = Store::order($user);

    $updated = changeStatus()->handle($order, OrderStatus::Processing, 'Packing now');

    expect($updated->status)->toBe(OrderStatus::Processing)
        ->and($order->history()->count())->toBe(1)
        ->and($order->history()->first()->note)->toBe('Packing now');

    Mail::assertQueued(
        OrderStatusChanged::class,
        fn($mail) => $mail->hasTo($user->email) && $mail->status === OrderStatus::Processing,
    );
});

it('refuses a step that is not allowed and changes nothing', function () {
    $order = Store::order(Store::customer());

    expect(fn() => changeStatus()->handle($order, OrderStatus::Delivered))->toThrow(ValidationException::class)
        ->and($order->fresh()->status)->toBe(OrderStatus::Pending);

    Mail::assertNothingQueued();
});

it('lets a customer cancel a pending order', function () {
    $order = Store::order(Store::customer());

    $updated = changeStatus()->handle($order, OrderStatus::Cancelled, null, byCustomer: true);

    expect($updated->status)->toBe(OrderStatus::Cancelled);
});

it('does not let a customer cancel an order that is already being prepared', function () {
    $order = Store::order(Store::customer(), ['status' => OrderStatus::Processing]);

    expect(fn() => changeStatus()->handle($order, OrderStatus::Cancelled, null, byCustomer: true))
        ->toThrow(ValidationException::class)
        ->and($order->fresh()->status)->toBe(OrderStatus::Processing);
});

it('puts the items back on the shelf when an order is cancelled', function () {
    $variant = Store::variant(['stock' => 7]); // 3 are in the order, so 7 are left on the shelf
    $order = Store::order(Store::customer(), [], [['variant' => $variant, 'quantity' => 3]]);

    changeStatus()->handle($order, OrderStatus::Cancelled);

    expect($variant->fresh()->stock)->toBe(10);
});

it('gives a one-time coupon back when its order is cancelled', function () {
    $user = Store::customer();
    $coupon = Store::coupon(['user_id' => $user->id, 'used_at' => now()]);
    $order = Store::order($user, ['coupon_id' => $coupon->id, 'coupon_code' => $coupon->code]);

    changeStatus()->handle($order, OrderStatus::Cancelled);

    expect($coupon->fresh()->used_at)->toBeNull();
});

it('gives a use back to a promo code when its order is cancelled', function () {
    $user = Store::customer();
    $coupon = Store::coupon(['source' => 'promo', 'times_used' => 3]);
    $order = Store::order($user, ['coupon_id' => $coupon->id, 'coupon_code' => $coupon->code]);

    changeStatus()->handle($order, OrderStatus::Cancelled);

    expect($coupon->fresh()->times_used)->toBe(2);
});

it('marks a cash-on-delivery order as paid when it is delivered', function () {
    $order = Store::order(Store::customer(), [
        'status' => OrderStatus::Shipped,
        'payment_method' => PaymentMethod::Cod,
    ]);

    $updated = changeStatus()->handle($order, OrderStatus::Delivered);

    expect($updated->payment_status)->toBe(PaymentStatus::Paid);
});

it('does not touch the payment of a card order on delivery', function () {
    $order = Store::order(Store::customer(), [
        'status' => OrderStatus::Shipped,
        'payment_method' => PaymentMethod::Stripe,
    ]);

    $updated = changeStatus()->handle($order, OrderStatus::Delivered);

    expect($updated->payment_status)->toBe(PaymentStatus::Unpaid);
});

it('sends no email when told not to', function () {
    $order = Store::order(Store::customer());

    changeStatus()->handle($order, OrderStatus::Cancelled, null, notify: false);

    Mail::assertNothingQueued();
});

// If this one fails, GrantOrderReward works differently from what I assumed: send me that file.
it('rewards a delivered order that reaches a tier with a coupon', function () {
    CouponTier::forceCreate(['min_subtotal' => 100, 'percent' => 10, 'max_discount' => null]);
    $user = Store::customer();
    $order = Store::order($user, ['status' => OrderStatus::Shipped, 'subtotal' => 150, 'total' => 150]);

    changeStatus()->handle($order, OrderStatus::Delivered);

    $reward = Coupon::where('user_id', $user->id)->where('source', 'auto')->first();

    expect($reward)->not->toBeNull()
        ->and($reward->percent)->toBe(10)
        ->and($reward->earned_from_order_id)->toBe($order->id);

    Mail::assertQueued(CouponIssued::class);
});

it('gives no reward to a delivered order below every tier', function () {
    CouponTier::forceCreate(['min_subtotal' => 100, 'percent' => 10, 'max_discount' => null]);
    $user = Store::customer();
    $order = Store::order($user, ['status' => OrderStatus::Shipped, 'subtotal' => 50, 'total' => 50]);

    changeStatus()->handle($order, OrderStatus::Delivered);

    expect(Coupon::where('user_id', $user->id)->where('source', 'auto')->count())->toBe(0);
});
