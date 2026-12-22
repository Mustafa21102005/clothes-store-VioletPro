<?php

use App\Http\Controllers\Admin\AttributeValueController;
use App\Http\Controllers\Admin\CategoryController;
use App\Http\Controllers\Admin\ColorImageController;
use App\Http\Controllers\Admin\CouponController;
use App\Http\Controllers\Admin\CouponTierController;
use App\Http\Controllers\Admin\CustomerController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\ProductColorController;
use App\Http\Controllers\Admin\ProductController;
use App\Http\Controllers\Admin\ProductVariantController;
use App\Http\Controllers\Admin\ReviewController;
use App\Http\Controllers\Admin\SeasonController;
use App\Http\Controllers\Admin\TestimonialController;
use App\Http\Controllers\Admin\OrderController;
use App\Http\Controllers\Admin\SiteSettingController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'verified', 'admin'])->prefix('admin')->name('admin.')->group(function () {

    Route::get('/', [DashboardController::class, 'index'])->name('dashboard');

    Route::get('products', [ProductController::class, 'index'])->name('products.index');

    Route::get('products/create', [ProductController::class, 'create'])->name('products.create');

    Route::post('products', [ProductController::class, 'store'])->name('products.store');

    Route::get('products/{product}/edit', [ProductController::class, 'edit'])->name('products.edit');

    Route::put('products/{product}', [ProductController::class, 'update'])->name('products.update');

    Route::patch('products/{product}/flags', [ProductController::class, 'updateFlags'])->name('products.flags');

    Route::delete('products/{product}', [ProductController::class, 'destroy'])->name('products.destroy');

    Route::get('categories', [CategoryController::class, 'index'])->name('categories.index');

    Route::post('categories', [CategoryController::class, 'store'])->name('categories.store');

    Route::put('categories/{category}', [CategoryController::class, 'update'])->name('categories.update');

    Route::patch('categories/{category}/active', [CategoryController::class, 'toggle'])->name('categories.toggle');

    Route::delete('categories/{category}', [CategoryController::class, 'destroy'])->name('categories.destroy');

    Route::get('attributes', [AttributeValueController::class, 'index'])->name('attributes.index');

    Route::post('attributes/{attribute}/values', [AttributeValueController::class, 'store'])
        ->name('attributes.values.store');

    Route::put('attribute-values/{attributeValue}', [AttributeValueController::class, 'update'])
        ->name('attributes.values.update');

    Route::patch('attribute-values/{attributeValue}/active', [AttributeValueController::class, 'toggle'])
        ->name('attributes.values.toggle');

    Route::delete('attribute-values/{attributeValue}', [AttributeValueController::class, 'destroy'])
        ->name('attributes.values.destroy');

    Route::get('seasons', [SeasonController::class, 'index'])->name('seasons.index');

    Route::post('seasons/preset', [SeasonController::class, 'preset'])->name('seasons.preset');

    Route::patch('seasons/{attributeValue}', [SeasonController::class, 'update'])->name('seasons.update');

    Route::get('orders', [OrderController::class, 'index'])->name('orders.index');

    Route::get('orders/{order}', [OrderController::class, 'show'])->name('orders.show');

    Route::patch('orders/{order}/status', [OrderController::class, 'updateStatus'])->name('orders.status');

    Route::get('customers', [CustomerController::class, 'index'])->name('customers.index');

    Route::get('customers/{user}', [CustomerController::class, 'show'])->name('customers.show');

    // Coupons. The fixed words ("customers", "tiers") never clash with {coupon}, because {coupon} is only used with DELETE.
    Route::get('coupons', [CouponController::class, 'index'])->name('coupons.index');

    Route::post('coupons', [CouponController::class, 'store'])->name('coupons.store');

    Route::get('coupons/customers', [CouponController::class, 'customers'])->name('coupons.customers'); // customer search for the "send" form

    Route::delete('coupons/{coupon}', [CouponController::class, 'destroy'])->name('coupons.destroy');

    Route::get('coupons/tiers', [CouponTierController::class, 'index'])->name('coupons.tiers.index');

    Route::post('coupons/tiers', [CouponTierController::class, 'store'])->name('coupons.tiers.store');

    Route::put('coupons/tiers/{tier}', [CouponTierController::class, 'update'])->name('coupons.tiers.update');

    Route::delete('coupons/tiers/{tier}', [CouponTierController::class, 'destroy'])->name('coupons.tiers.destroy');

    Route::post('coupons/promo', [CouponController::class, 'storePromo'])->name('coupons.promo.store');

    Route::patch('coupons/{coupon}/end', [CouponController::class, 'end'])->name('coupons.end');

    Route::patch('coupons/{coupon}/feature', [CouponController::class, 'feature'])->name('coupons.feature');

    Route::get('reviews', [ReviewController::class, 'index'])->name('reviews.index');

    Route::patch('reviews/{review}/visibility', [ReviewController::class, 'toggle'])->name('reviews.toggle');

    Route::get('testimonials', [TestimonialController::class, 'index'])->name('testimonials.index');

    Route::patch('testimonials/{testimonial}/visibility', [TestimonialController::class, 'toggle'])
        ->name('testimonials.toggle');

    // scopeBindings(): Laravel looks up {color} only among THIS product's colors, and {image} only among THIS color's images. So a URL like /products/1/colors/99 can never touch another product's data, even with a real color id.
    Route::scopeBindings()->group(function () {
        Route::post('products/{product}/colors', [ProductColorController::class, 'store'])
            ->name('products.colors.store');

        Route::put('products/{product}/colors/{color}', [ProductColorController::class, 'update'])
            ->name('products.colors.update');

        Route::delete('products/{product}/colors/{color}', [ProductColorController::class, 'destroy'])
            ->name('products.colors.destroy');

        Route::post('products/{product}/colors/{color}/images', [ColorImageController::class, 'store'])
            ->name('products.colors.images.store');

        Route::patch(
            'products/{product}/colors/{color}/images/{image}/primary',
            [ColorImageController::class, 'makePrimary']
        )->name('products.colors.images.primary');

        Route::delete('products/{product}/colors/{color}/images/{image}', [ColorImageController::class, 'destroy'])
            ->name('products.colors.images.destroy');

        Route::post('products/{product}/colors/{color}/variants', [ProductVariantController::class, 'store'])
            ->name('products.colors.variants.store');

        Route::patch(
            'products/{product}/colors/{color}/variants/{variant}',
            [ProductVariantController::class, 'update']
        )->name('products.colors.variants.update');

        Route::delete(
            'products/{product}/colors/{color}/variants/{variant}',
            [ProductVariantController::class, 'destroy']
        )->name('products.colors.variants.destroy');
    });

    Route::get('settings', [SiteSettingController::class, 'edit'])->name('settings.edit');

    // POST (not PUT): this form uploads a file, and PHP does not read files sent with PUT.
    Route::post('settings', [SiteSettingController::class, 'update'])->name('settings.update');
});
