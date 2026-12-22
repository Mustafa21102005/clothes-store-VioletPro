<?php

use App\Actions\ChangeOrderStatus;
use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Models\Order;
use Illuminate\Support\Facades\Mail;
use Stripe\StripeClient;
use Tests\Support\Store;

beforeEach(fn() => Mail::fake());

// Replaces Stripe with a fake that only records what it was asked to do.
function fakeStripe(bool $refundFails = false): stdClass
{
    $log = new stdClass;
    $log->refunds = [];
    $log->expired = [];

    $stripe = new stdClass;
    $stripe->refunds = new class($log, $refundFails)
    {
        public function __construct(private stdClass $log, private bool $fail) {}

        public function create(array $params): void
        {
            if ($this->fail) {
                throw new RuntimeException('Stripe is down');
            }

            $this->log->refunds[] = $params;
        }
    };
    $stripe->checkout = new stdClass;
    $stripe->checkout->sessions = new class($log)
    {
        public function __construct(private stdClass $log) {}

        public function expire(string $id): void
        {
            $this->log->expired[] = $id;
        }
    };

    app()->bind(StripeClient::class, fn() => $stripe);

    return $log;
}

function cardOrder(PaymentStatus $payment): Order
{
    return Store::order(Store::customer(), [
        'payment_method' => PaymentMethod::Stripe,
        'payment_status' => $payment,
        'stripe_session_id' => 'cs_test_1',
        'stripe_payment_intent_id' => 'pi_test_1',
    ]);
}

function cancel(Order $order): Order
{
    return app(ChangeOrderStatus::class)->handle($order, OrderStatus::Cancelled);
}

it('refunds a paid card order when it is cancelled', function () {
    $stripe = fakeStripe();

    $order = cancel(cardOrder(PaymentStatus::Paid));

    expect($stripe->refunds)->toBe([['payment_intent' => 'pi_test_1']])
        ->and($order->fresh()->payment_status)->toBe(PaymentStatus::Refunded)
        ->and($order->fresh()->status)->toBe(OrderStatus::Cancelled);
});

it('keeps the order marked as paid when the refund fails, so it can be refunded by hand', function () {
    fakeStripe(refundFails: true);

    $order = cancel(cardOrder(PaymentStatus::Paid));

    expect($order->fresh()->status)->toBe(OrderStatus::Cancelled)
        ->and($order->fresh()->payment_status)->toBe(PaymentStatus::Paid);
});

it("closes Stripe's payment page for an unpaid card order", function () {
    $stripe = fakeStripe();

    cancel(cardOrder(PaymentStatus::Unpaid));

    expect($stripe->expired)->toBe(['cs_test_1'])
        ->and($stripe->refunds)->toBe([]);
});

it('does not call Stripe for a cash on delivery order', function () {
    $stripe = fakeStripe();

    cancel(Store::order(Store::customer()));

    expect($stripe->refunds)->toBe([])
        ->and($stripe->expired)->toBe([]);
});
