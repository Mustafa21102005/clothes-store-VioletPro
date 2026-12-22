<?php

namespace App\Http\Controllers;

use App\Actions\ChangeOrderStatus;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Mail\OrderPlaced;
use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Stripe\Exception\SignatureVerificationException;
use Stripe\StripeClient;
use Stripe\Webhook;

class StripeWebhookController extends Controller
{
    public function __invoke(Request $request, ChangeOrderStatus $changeStatus): Response
    {
        // 1. Check the message really comes from Stripe. Without this, anyone could post "payment received"
        // to this URL and get free orders. The signature is made with your webhook secret, which only Stripe and you know.
        try {
            $event = Webhook::constructEvent(
                $request->getContent(), // the raw body, exactly as it arrived (the signature is computed over it)
                (string) $request->header('Stripe-Signature'),
                (string) config('services.stripe.webhook_secret'),
            );
        } catch (\UnexpectedValueException | SignatureVerificationException) {
            return response('Invalid webhook', 400);
        }

        $session = $event->data->object;

        // 2. Find our order using the id we attached in CreateStripeCheckoutSession.
        $order = Order::find($session->metadata['order_id'] ?? null);

        if ($order) {
            match ($event->type) {
                'checkout.session.completed' => $this->paymentCompleted($order, $session),
                'checkout.session.expired' => $this->sessionExpired($order, $changeStatus),
                default => null, // other events are not needed, we just answer "ok"
            };
        }

        // 3. Always answer 200 quickly, otherwise Stripe keeps retrying.
        return response('ok');
    }

    private function paymentCompleted(Order $order, $session): void
    {
        if ($session->payment_status !== 'paid') {
            return;
        }

        $refundNeeded = false;
        $nowPaid = false;

        DB::transaction(function () use ($order, $session, &$refundNeeded, &$nowPaid) {
            // Lock the order so two deliveries of the same event can't both run this.
            $order = Order::query()->lockForUpdate()->find($order->id);

            // Already Paid or Refunded: Stripe delivered the event twice, nothing to do.
            if ($order->payment_status !== PaymentStatus::Unpaid) {
                return;
            }

            // Keep the payment id in both cases: we need it for a refund.
            $order->stripe_payment_intent_id = $session->payment_intent;

            if ($order->status === OrderStatus::Cancelled) {
                // The money arrived for an order we cancelled meanwhile: it must be returned.
                $refundNeeded = true;
            } else {
                $order->payment_status = PaymentStatus::Paid;
                $nowPaid = true;
            }

            $order->save();
        });

        if ($refundNeeded) {
            // No try/catch on purpose: if this fails, the webhook answers 500, and Stripe retries it later.
            (new StripeClient(config('services.stripe.secret')))
                ->refunds->create(['payment_intent' => $session->payment_intent]);

            $order->forceFill(['payment_status' => PaymentStatus::Refunded])->save();
        }

        // The confirmation email for card orders is sent now, because only now is the order really paid.
        if ($nowPaid) {
            Mail::to($order->user)->send(new OrderPlaced($order));
        }
    }

    private function sessionExpired(Order $order, ChangeOrderStatus $changeStatus): void
    {
        // Only cancel an order that is still waiting and unpaid. cancelling restocks the items and gives
        // the coupon back (your existing action does it) and emails the customer.
        if ($order->status === OrderStatus::Pending && $order->payment_status === PaymentStatus::Unpaid) {
            $changeStatus->handle($order, OrderStatus::Cancelled, 'The card payment was not completed in time.');
        }
    }
}
