<?php

namespace App\Actions;

use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Mail\OrderStatusChanged;
use App\Models\Coupon;
use App\Models\Order;
use App\Models\ProductVariant;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\ValidationException;
use Stripe\Exception\InvalidRequestException;
use Stripe\StripeClient;

class ChangeOrderStatus
{
    public function __construct(private GrantOrderReward $grantReward) {}

    // $notify = false skips the status email (used when the card payment could not even be started).
    public function handle(
        Order $order,
        OrderStatus $to,
        ?string $note = null,
        bool $byCustomer = false,
        bool $notify = true,
    ): Order {
        $order = DB::transaction(function () use ($order, $to, $note, $byCustomer, $notify) {
            $order = Order::query()->lockForUpdate()->findOrFail($order->id);

            if ($byCustomer && ! $order->status->canBeCancelledByCustomer()) {
                throw ValidationException::withMessages([
                    'status' => 'This order can no longer be cancelled online. Please contact us.',
                ]);
            }

            if (! $order->status->canTransitionTo($to)) {
                throw ValidationException::withMessages([
                    'status' => "An order that is {$order->status->label()} can't be changed to {$to->label()}.",
                ]);
            }

            // Cancelling puts the goods back on the shelf and gives the customer's coupon back.
            if ($to === OrderStatus::Cancelled) {
                $this->restock($order);
                $this->releaseCoupon($order);
            }

            $order->status = $to;

            // With cash on delivery, the money is collected when the package arrives.
            if (
                $to === OrderStatus::Delivered
                && $order->payment_method === PaymentMethod::Cod
                && $order->payment_status === PaymentStatus::Unpaid
            ) {
                $order->payment_status = PaymentStatus::Paid;
            }

            $order->save();

            $order->history()->create(['status' => $to, 'note' => $note]);

            // A delivered order may earn a coupon for the next purchase.
            if ($to === OrderStatus::Delivered) {
                $this->grantReward->handle($order);
            }

            // Tell the customer about every change except "Pending" (the confirmation email covers that one).
            if ($notify && $to !== OrderStatus::Pending) {
                Mail::to($order->user)->send(new OrderStatusChanged($order, $to, $note));
            }

            return $order;
        });

        // The money part happens AFTER the transaction is saved, so a slow Stripe call never keeps rows locked.
        if ($to === OrderStatus::Cancelled) {
            $this->settleStripePayment($order);
        }

        return $order;
    }

    // A cancelled card order: refund it if it was paid, or close Stripe's payment page if it was not.
    private function settleStripePayment(Order $order): void
    {
        if ($order->payment_method !== PaymentMethod::Stripe) {
            return;
        }

        $stripe = app(StripeClient::class);

        if ($order->payment_status === PaymentStatus::Paid && $order->stripe_payment_intent_id) {
            try {
                $stripe->refunds->create(['payment_intent' => $order->stripe_payment_intent_id]);
                $order->forceFill(['payment_status' => PaymentStatus::Refunded])->save();
            } catch (\Throwable $e) {
                // The order IS cancelled, but the refund failed. We leave the payment as "Paid" on purpose: a cancelled
                // order that still says Paid is the signal to refund it by hand in the Stripe Dashboard.
                report($e);
            }

            return;
        }

        if ($order->payment_status === PaymentStatus::Unpaid && $order->stripe_session_id) {
            try {
                // Closes the payment page, so the customer can't pay for an order we just cancelled.
                $stripe->checkout->sessions->expire($order->stripe_session_id);
            } catch (InvalidRequestException) {
                // Already expired or already completed: nothing left to close.
            }
        }
    }

    private function restock(Order $order): void
    {
        foreach ($order->items()->get() as $item) {
            // product_variant_id is null if the variant was deleted from the catalog since: nothing to restock then.
            if ($item->product_variant_id) {
                // increment() runs "stock = stock + N" inside MySQL itself, so it is safe even with simultaneous orders.
                ProductVariant::whereKey($item->product_variant_id)->increment('stock', $item->quantity);
            }
        }
    }

    private function releaseCoupon(Order $order): void
    {
        if (! $order->coupon_id) {
            return;
        }

        $coupon = Coupon::query()->lockForUpdate()->find($order->coupon_id);

        if (! $coupon) {
            return;
        }

        if ($coupon->isPromo()) {
            // A cancelled order gives its use back, so the code's usage limit stays honest.
            if ($coupon->times_used > 0) {
                $coupon->decrement('times_used');
            }
        } else {
            $coupon->update(['used_at' => null]);
        }
    }
}
