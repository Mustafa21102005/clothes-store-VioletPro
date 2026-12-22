<?php

namespace App\Actions;

use App\Models\Order;
use Stripe\StripeClient;

// Turns a saved order into a Stripe Checkout page and returns its URL. It never decides prices: it copies the amounts that PlaceOrder already saved, so what the customer pays always equals the order total.
class CreateStripeCheckoutSession
{
    public function handle(Order $order): string
    {
        $order->loadMissing(['items', 'user']);

        $stripe = new StripeClient(config('services.stripe.secret'));

        // Stripe wants whole cents: 19.99 becomes 1999. round() avoids float errors like 19.989999.
        $cents = fn($amount): int => (int) round(((float) $amount) * 100);

        // One Stripe line per order item. price_data describes the price on the spot, so no Price IDs are needed.
        $lineItems = $order->items->map(fn($item) => [
            'quantity' => $item->quantity,
            'price_data' => [
                'currency' => 'usd',
                'unit_amount' => $cents($item->unit_price),
                'product_data' => [
                    'name' => $item->product_name,
                    'description' => "{$item->color_name}, size {$item->size}",
                ],
            ],
        ])->all();

        // Shipping is just one more line, only when it costs something.
        if ((float) $order->shipping_total > 0) {
            $lineItems[] = [
                'quantity' => 1,
                'price_data' => [
                    'currency' => 'usd',
                    'unit_amount' => $cents($order->shipping_total),
                    'product_data' => ['name' => 'Shipping'],
                ],
            ];
        }

        $params = [
            'mode' => 'payment', // one-time payment (not a subscription)
            // Both go to the customer's order page. After paying they see the order; if they back out they land on the same page, where the unpaid order can still be cancelled.
            'success_url' => route('orders.show', ['order' => $order, 'placed' => 1]),
            'cancel_url' => route('orders.show', $order),
            'line_items' => $lineItems,
            'customer_email' => $order->user->email, // pre-fills the email on Stripe's page
            'client_reference_id' => (string) $order->id,
            // The webhook reads this to know WHICH order a payment belongs to.
            'metadata' => ['order_id' => (string) $order->id, 'order_number' => $order->number],
            // Stripe's minimum is 30 minutes. If unpaid by then, Stripe sends us "checkout.session.expired", and the
            // webhook cancels the order, which puts the stock back. 31 minutes leaves room for clock differences.
            'expires_at' => now()->addMinutes(31)->timestamp,
            // The settings from your Checkout Studio snippet:
            'billing_address_collection' => 'auto',
            'submit_type' => 'auto',
            'integration_identifier' => 'hosted_web_0001',
            'origin_context' => 'web',
        ];

        // Your coupon, as a one-time Stripe coupon for exactly this order, so Stripe's total matches yours.
        if ((float) $order->discount_total > 0) {
            $coupon = $stripe->coupons->create([
                'amount_off' => $cents($order->discount_total),
                'currency' => 'usd',
                'duration' => 'once',
                'max_redemptions' => 1,
                'name' => $order->coupon_code ? "Coupon {$order->coupon_code}" : 'Discount',
            ]);

            $params['discounts'] = [['coupon' => $coupon->id]];
        }

        $session = $stripe->checkout->sessions->create($params);

        // forceFill skips the "fillable" list, so we don't need to edit your Order model.
        $order->forceFill(['stripe_session_id' => $session->id])->save();

        return $session->url; // the address of Stripe's payment page
    }
}
