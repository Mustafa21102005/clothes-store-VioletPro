<?php

use App\Enums\OrderStatus;
use App\Mail\AbandonedCartReminder;
use App\Mail\CouponIssued;
use App\Mail\OrderPlaced;
use App\Mail\OrderStatusChanged;
use Tests\Support\Store;

// These tests check things that must be in the email whatever the wording is: ids, names, links.

it('renders the order confirmation with the items and the payment method', function () {
    $user = Store::customer(['name' => 'Alice']);
    $variant = Store::variant();
    $order = Store::order($user, [], [['variant' => $variant, 'quantity' => 2]]);

    $html = (new OrderPlaced($order))->render();

    expect($html)->toContain($variant->color->product->name)
        ->toContain("#{$order->id}")
        ->toContain('Cash on Delivery')
        ->toContain("orders/{$order->id}"); // the button that leads to the order page
});

it('renders a status email for every status the customer is told about', function () {
    $order = Store::order(Store::customer());

    foreach ([OrderStatus::Processing, OrderStatus::Shipped, OrderStatus::Delivered, OrderStatus::Cancelled] as $status) {
        $mail = new OrderStatusChanged($order, $status, 'A note for you');

        expect($mail->render())->toContain("#{$order->id}")->toContain('A note for you')
            ->and($mail->envelope()->subject)->not->toBeEmpty();
    }
});

it('renders the coupon email with the code', function () {
    $user = Store::customer();
    $coupon = Store::coupon(['user_id' => $user->id, 'code' => 'WELCOME15']);

    expect((new CouponIssued($coupon))->render())->toContain('WELCOME15');
});

it('renders the cart reminder with the items and a working unsubscribe link', function () {
    $user = Store::customer();
    $lines = [['name' => 'Test Shirt', 'color' => 'Black', 'size' => 'M', 'quantity' => 1, 'line_total' => 50.0]];

    $html = (new AbandonedCartReminder($user, $lines, 50.0))->render();

    expect($html)->toContain('Test Shirt')
        ->toContain("cart-reminders/unsubscribe/{$user->id}")
        ->toContain('signature=');
});
