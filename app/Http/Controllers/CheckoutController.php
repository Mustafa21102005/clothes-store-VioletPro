<?php

namespace App\Http\Controllers;

use App\Actions\ChangeOrderStatus;
use App\Actions\CreateStripeCheckoutSession;
use App\Actions\PlaceOrder;
use App\Actions\ResolveCoupon;
use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Http\Requests\PlaceOrderRequest;
use App\Models\Coupon;
use App\Support\AddressPresenter;
use App\Support\CartManager;
use App\Support\Pricing;
use Illuminate\Http\RedirectResponse;
use Symfony\Component\HttpFoundation\Response as SymfonyResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Throwable;

class CheckoutController extends Controller
{
    /**
     * Show the form for creating a new resource.
     */
    public function create(
        Request $request,
        CartManager $cartManager,
        ResolveCoupon $resolveCoupon
    ): Response|RedirectResponse {
        $summary = $cartManager->summary();

        if ($summary['lines']->isEmpty()) {
            return redirect()->route('products.index');
        }

        if ($summary['has_issues']) {
            return redirect()->route('cart.index');
        }

        $user = $request->user();
        $subtotal = $summary['subtotal'];
        $shipping = Pricing::shipping($subtotal);

        // The coupon the customer applied earlier (kept in the session). It is checked again on every visit,because it may have expired, or the cart may have shrunk below the coupon's minimum.
        $coupon   = null;
        $discount = 0.0;

        if ($code = session('checkout_coupon')) {
            try {
                $coupon   = $resolveCoupon->handle($code, $user, $subtotal);
                $discount = $coupon->discountFor($subtotal);
            } catch (ValidationException) {
                session()->forget('checkout_coupon'); // no longer valid: quietly drop it
            }
        }

        // Coupons the customer owns and could use right now, as one-click suggestions.
        $available = Coupon::usableBy($user)
            ->where('min_subtotal', '<=', $subtotal)
            ->when($coupon, fn($query) => $query->whereKeyNot($coupon->id))
            ->orderBy('expires_at')
            ->get()
            ->map(fn(Coupon $c) => [
                'code' => $c->code,
                'percent' => $c->percent,
                'max_discount' => $c->max_discount !== null ? (float) $c->max_discount : null,
                'min_subtotal' => (float) $c->min_subtotal,
                'expires_at' => $c->expires_at?->toIso8601String(),
            ])
            ->values();

        return Inertia::render('checkout/Index', [
            ...$summary,
            'shipping' => $shipping,
            'discount' => $discount,
            'total' => round($subtotal - $discount + $shipping, 2),
            'coupon' => $coupon ? [
                'code' => $coupon->code,
                'percent' => $coupon->percent,
                'max_discount' => $coupon->max_discount !== null ? (float) $coupon->max_discount : null,
                'discount' => $discount,
            ] : null,
            'available_coupons' => $available,
            'free_shipping_over' => (float) config('store.shipping.free_over'),
            'addresses' => AddressPresenter::forUser($user),
            'categories' => AddressPresenter::categoriesFor($user),
            'payment_methods' => [
                [
                    'value' => PaymentMethod::Cod->value,
                    'label' => PaymentMethod::Cod->label(),
                    'description' => 'Pay in cash when your order arrives.',
                    'available' => true,
                ],
                [
                    'value' => PaymentMethod::Stripe->value,
                    'label' => PaymentMethod::Stripe->label(),
                    'description' => "Pay online with your card on Stripe's secure page.",
                    'available' => filled(config('services.stripe.secret')),
                ],
            ],
        ]);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(
        PlaceOrderRequest $request,
        CartManager $cartManager,
        PlaceOrder $placeOrder,
        CreateStripeCheckoutSession $createStripeSession,
        ChangeOrderStatus $changeStatus,
    ): RedirectResponse|SymfonyResponse {
        $cart = $cartManager->current();

        if ($cart === null) {
            return redirect()->route('products.index');
        }

        $method = PaymentMethod::from($request->validated('payment_method'));

        // The order is saved first (stock reserved, coupon used, cart emptied), exactly as for cash on delivery.
        $order = $placeOrder->handle(
            $request->user(),
            $cart,
            $request->user()->addresses()->with('category')->findOrFail($request->validated('address_id')),
            $method,
            $request->validated('notes'),
            session('checkout_coupon'), // the applied coupon code, or null
        );

        session()->forget('checkout_coupon'); // it was spent, so forget it

        if ($method === PaymentMethod::Stripe) {
            try {
                // Inertia::location sends the browser to an address OUTSIDE the app (Stripe's page).
                // A normal redirect() can't do that for an Inertia request.
                return Inertia::location($createStripeSession->handle($order));
            } catch (Throwable $e) {
                report($e); // writes the real error to storage/logs/laravel.log

                // Stripe could not be reached or is misconfigured. Undo the order: this restocks the items and gives the
                // coupon back. notify: false = no "cancelled" email, since the customer never got a confirmation.
                $changeStatus->handle(
                    $order,
                    OrderStatus::Cancelled,
                    'The card payment could not be started.',
                    notify: false
                );

                // Put the items back in the cart so the customer doesn't have to find them again.
                foreach ($order->items as $item) {
                    if ($item->product_variant_id) {
                        $cart->items()->create([
                            'product_variant_id' => $item->product_variant_id,
                            'quantity' => $item->quantity,
                        ]);
                    }
                }

                // Apply the same coupon again for the next try.
                session(['checkout_coupon' => $order->coupon_code]);

                Inertia::flash('toast', [
                    'type' => 'error',
                    'message' => "We couldn't start the card payment. Your cart is unchanged, please try again.",
                ]);

                return redirect()->route('cart.index');
            }
        }

        return redirect()->route('orders.show', ['order' => $order, 'placed' => 1]);
    }
}
