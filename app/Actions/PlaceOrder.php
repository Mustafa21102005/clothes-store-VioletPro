<?php

namespace App\Actions;

use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Mail\OrderPlaced;
use App\Models\Address;
use App\Models\Cart;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\User;
use App\Support\Pricing;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\ValidationException;

class PlaceOrder
{
    public function __construct(private ResolveCoupon $resolveCoupon) {}

    public function handle(
        User $user,
        Cart $cart,
        Address $address,
        PaymentMethod $method,
        ?string $notes,
        ?string $couponCode = null
    ): Order {
        return DB::transaction(function () use ($user, $cart, $address, $method, $notes, $couponCode) {
            // Lock the cart: a second checkout waits here, then finds the cart empty.
            Cart::query()->whereKey($cart->id)->lockForUpdate()->firstOrFail();

            // Read the cart rows fresh from the database, not from anything the page sent.
            $items = $cart->items()->orderBy('id')->get();

            if ($items->isEmpty()) {
                throw ValidationException::withMessages(['cart' => 'Your cart is empty.']);
            }

            // lockForUpdate() locks these variant rows until the transaction ends. If another customer is buying
            // the same variant right now, they wait for us, then see the reduced stock. That prevents overselling.
            // Ordering by id keeps the locking order the same for everyone (prevents deadlocks).
            $variants = ProductVariant::query()
                ->whereIn('id', $items->pluck('product_variant_id'))
                ->orderBy('id')
                ->lockForUpdate()
                ->with(['color.product', 'color.images'])
                ->get()
                ->keyBy('id'); // keyBy turns the list into [id => variant] for quick lookup

            // Which products may be bought right now (active and not hidden by the season rule)?
            $buyableIds = Product::visible()
                ->whereIn('products.id', $variants->map(fn(ProductVariant $v) => $v->color->product_id)
                    ->unique())->pluck('products.id');

            $lines    = [];
            $subtotal = 0.0;

            foreach ($items as $item) {
                $variant = $variants->get($item->product_variant_id);
                $product = $variant?->color->product;

                if (! $variant || ! $product || ! $buyableIds->contains($product->id)) {
                    throw ValidationException::withMessages([
                        'cart' => ($product?->name ?? 'An item in your cart') . ' is no longer available. Please remove it from your cart.',
                    ]);
                }

                if ($variant->stock < $item->quantity) {
                    throw ValidationException::withMessages([
                        'cart' => "{$product->name} ({$variant->color->name}, size {$variant->size}): only {$variant->stock} left in stock.",
                    ]);
                }

                // The price comes from the DATABASE, never from the browser: variant price, else sale price, else normal price.
                $unit = (float) ($variant->price ?? $product->discount_price ?? $product->base_price);
                $lineTotal = round($unit * $item->quantity, 2);
                $subtotal += $lineTotal;

                $lines[] = [
                    'product_id' => $product->id,
                    'product_variant_id' => $variant->id,
                    'product_name' => $product->name,
                    'color_name' => $variant->color->name,
                    'color_hex' => $variant->color->hex,
                    'size' => $variant->size,
                    'image_path' => $variant->color->images->first()?->path,
                    'unit_price' => $unit,
                    'quantity' => $item->quantity,
                    'line_total' => $lineTotal,
                ];

                // The stock goes down right here, while the row is locked.
                $variant->decrement('stock', $item->quantity);
            }

            $subtotal = round($subtotal, 2);
            $shipping = Pricing::shipping($subtotal); // shipping depends on the subtotal BEFORE the discount

            // The coupon is checked again HERE, with its row locked, because it may have been used, expired, or stopped
            $coupon = $couponCode
                ? $this->resolveCoupon->handle($couponCode, $user, $subtotal, errorKey: 'coupon', lock: true)
                : null;

            $discount = $coupon ? $coupon->discountFor($subtotal) : 0.0;

            $order = $user->orders()->create([
                'status' => OrderStatus::Pending,
                'payment_method' => $method,
                'payment_status' => PaymentStatus::Unpaid,
                'subtotal' => $subtotal,
                'shipping_total' => $shipping,
                'discount_total' => $discount,
                'total' => round($subtotal - $discount + $shipping, 2),
                'coupon_id' => $coupon?->id,
                'coupon_code' => $coupon?->code,
                'shipping_label' => $address->category->name,
                'shipping_name' => $address->recipient_name,
                'shipping_phone' => $address->phone,
                'shipping_city' => $address->city,
                'shipping_district' => $address->district,
                'shipping_line' => $address->line,
                'shipping_postal_code' => $address->postal_code,
                'notes' => $notes,
            ]);

            $order->items()->createMany($lines);
            $order->history()->create(['status' => OrderStatus::Pending, 'note' => 'Order placed']);

            if ($coupon) {
                // A promo code can be used again, so it only counts the use. A one-time coupon is spent.
                $coupon->isPromo() ? $coupon->increment('times_used') : $coupon->update(['used_at' => now()]);
            }

            $cart->items()->delete();

            // Cash on delivery: confirm right away. Card orders get the confirmation from the Stripe webhook once paid.
            if ($method === PaymentMethod::Cod) {
                Mail::to($user)->send(new OrderPlaced($order));
            }

            return $order;
        });
    }
}
