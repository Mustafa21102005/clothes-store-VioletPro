<?php

use App\Enums\OrderStatus;
use App\Http\Controllers\AddressController;
use App\Http\Controllers\CartController;
use App\Http\Controllers\CartItemController;
use App\Http\Controllers\CartReminderUnsubscribeController;
use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\CheckoutCouponController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\MyCouponController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\ProductReviewController;
use App\Http\Controllers\SearchController;
use App\Http\Controllers\StripeWebhookController;
use App\Http\Controllers\TestimonialController;
use App\Http\Controllers\WishlistController;
use Illuminate\Support\Facades\Route;

Route::get('/', [HomeController::class, 'index'])->name('home');

Route::get('products', [ProductController::class, 'index'])->name('products.index');

Route::get('products/{slug}', [ProductController::class, 'show'])->name('products.show');

Route::get('search', [SearchController::class, 'index'])->name('search.index');

Route::get('search/suggest', [SearchController::class, 'suggest'])->name('search.suggest');

Route::get('cart', [CartController::class, 'index'])->name('cart.index');

Route::post('cart/items', [CartItemController::class, 'store'])->name('cart.items.store');

Route::patch('cart/items/{cartItem}', [CartItemController::class, 'update'])->name('cart.items.update');

Route::delete('cart/items/{cartItem}', [CartItemController::class, 'destroy'])->name('cart.items.destroy');

Route::get('cart-reminders/unsubscribe/{user}', CartReminderUnsubscribeController::class)
    ->middleware('signed') // rejects any URL whose signature doesn't match: this is what keeps it safe
    ->name('cart-reminders.unsubscribe');

Route::post('stripe/webhook', StripeWebhookController::class)->name('stripe.webhook');

Route::middleware('auth', 'verified')->group(function () {

    Route::get('wishlist', [WishlistController::class, 'index'])->name('wishlist.index');

    Route::post('wishlist', [WishlistController::class, 'store'])->name('wishlist.store');

    Route::delete('wishlist/{product}', [WishlistController::class, 'destroy'])->name('wishlist.destroy');

    Route::get('account/addresses', [AddressController::class, 'index'])->name('addresses.index');

    Route::post('account/addresses', [AddressController::class, 'store'])->name('addresses.store');

    Route::put('account/addresses/{address}', [AddressController::class, 'update'])->name('addresses.update');

    Route::patch('account/addresses/{address}/default', [AddressController::class, 'makeDefault'])
        ->name('addresses.default');

    Route::delete('account/addresses/{address}', [AddressController::class, 'destroy'])
        ->name('addresses.destroy');

    Route::get('account/coupons', [MyCouponController::class, 'index'])->name('coupons.index');

    Route::get('checkout', [CheckoutController::class, 'create'])->name('checkout.create');

    Route::post('checkout', [CheckoutController::class, 'store'])->name('checkout.store');

    Route::get('orders/{order}', [OrderController::class, 'show'])->name('orders.show');

    Route::get('orders', [OrderController::class, 'index'])->name('orders.index');

    Route::post('orders/{order}/cancel', [OrderController::class, 'cancel'])->name('orders.cancel');

    Route::post('orders/{order}/testimonial', [TestimonialController::class, 'store'])
        ->middleware('throttle:5,1')->name('orders.testimonial.store');

    // 10 attempts per minute.
    Route::post('checkout/coupon', [CheckoutCouponController::class, 'store'])->middleware('throttle:10,1')
        ->name('checkout.coupon.store');

    Route::delete('checkout/coupon', [CheckoutCouponController::class, 'destroy'])
        ->name('checkout.coupon.destroy');

    Route::post('products/{product}/review', [ProductReviewController::class, 'store'])
        ->name('products.review.store');

    Route::delete('products/{product}/review', [ProductReviewController::class, 'destroy'])
        ->name('products.review.destroy');
});

require __DIR__ . '/settings.php';

require __DIR__ . '/admin.php';
