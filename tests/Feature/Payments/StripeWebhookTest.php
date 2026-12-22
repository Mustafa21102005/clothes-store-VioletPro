<?php

use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Mail\OrderPlaced;
use App\Mail\OrderStatusChanged;
use Illuminate\Support\Facades\Mail;
use Tests\Support\Store;

beforeEach(function () {
    Mail::fake();
    config([
        'services.stripe.webhook_secret' => 'whsec_test_secret',
        'services.stripe.secret' => 'sk_test_dummy',
    ]);
});

// Sends a correctly signed Stripe event to the webhook, exactly like Stripe's servers would.
// It receives the test case as its first argument, because the test case is what can make the request.
function sendStripeEvent(mixed $test, string $type, array $object): Illuminate\Testing\TestResponse
{
    $payload = Store::stripeEvent($type, $object);

    return $test->call(
        'POST',
        '/stripe/webhook',
        [],
        [],
        [],
        Store::stripeHeaders($payload, 'whsec_test_secret'),
        $payload,
    );
}

function paidSession(int $orderId, string $paymentStatus = 'paid'): array
{
    return [
        'id' => 'cs_test_1',
        'object' => 'checkout.session',
        'payment_status' => $paymentStatus,
        'payment_intent' => 'pi_123',
        'metadata' => ['order_id' => (string) $orderId],
    ];
}

it('rejects a message with a wrong signature', function () {
    $payload = Store::stripeEvent('checkout.session.completed', paidSession(1));

    $this->call('POST', '/stripe/webhook', [], [], [], [
        'HTTP_STRIPE_SIGNATURE' => 't=1,v1=forged',
        'CONTENT_TYPE' => 'application/json',
    ], $payload)->assertStatus(400);
});

it('marks a card order as paid and sends the confirmation email', function () {
    $user = Store::customer();
    $order = Store::order($user, ['payment_method' => PaymentMethod::Stripe]);

    sendStripeEvent($this, 'checkout.session.completed', paidSession($order->id))->assertOk();

    $order->refresh();

    expect($order->payment_status)->toBe(PaymentStatus::Paid)
        ->and($order->stripe_payment_intent_id)->toBe('pi_123');

    Mail::assertQueued(OrderPlaced::class, fn($mail) => $mail->hasTo($user->email));
});

it('does nothing the second time Stripe delivers the same event', function () {
    $order = Store::order(Store::customer(), ['payment_method' => PaymentMethod::Stripe]);

    sendStripeEvent($this, 'checkout.session.completed', paidSession($order->id))->assertOk();
    sendStripeEvent($this, 'checkout.session.completed', paidSession($order->id))->assertOk();

    Mail::assertQueued(OrderPlaced::class, 1); // one email, not two
});

it('ignores a session that was not actually paid', function () {
    $order = Store::order(Store::customer(), ['payment_method' => PaymentMethod::Stripe]);

    sendStripeEvent($this, 'checkout.session.completed', paidSession($order->id, 'unpaid'))->assertOk();

    expect($order->fresh()->payment_status)->toBe(PaymentStatus::Unpaid);
    Mail::assertNothingQueued();
});

it('answers ok for an order that does not exist', function () {
    sendStripeEvent($this, 'checkout.session.completed', paidSession(999999))->assertOk();

    Mail::assertNothingQueued();
});

it('cancels an unpaid card order when its payment page expires, and restocks it', function () {
    $variant = Store::variant(['stock' => 8]);
    $order = Store::order(
        Store::customer(),
        ['payment_method' => PaymentMethod::Stripe],
        [['variant' => $variant, 'quantity' => 2]],
    );

    sendStripeEvent($this, 'checkout.session.expired', paidSession($order->id, 'unpaid'))->assertOk();

    expect($order->fresh()->status)->toBe(OrderStatus::Cancelled)
        ->and($variant->fresh()->stock)->toBe(10);

    Mail::assertQueued(OrderStatusChanged::class);
});

it('leaves an order alone when an expiry arrives after it moved on', function () {
    $order = Store::order(Store::customer(), [
        'payment_method' => PaymentMethod::Stripe,
        'status' => OrderStatus::Processing,
        'payment_status' => PaymentStatus::Paid,
    ]);

    sendStripeEvent($this, 'checkout.session.expired', paidSession($order->id))->assertOk();

    expect($order->fresh()->status)->toBe(OrderStatus::Processing);
    Mail::assertNothingQueued();
});

it('answers ok to event types it does not handle', function () {
    sendStripeEvent($this, 'invoice.paid', ['id' => 'in_1', 'object' => 'invoice'])->assertOk();
});
