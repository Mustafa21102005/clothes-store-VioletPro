<?php

return [
    'shipping' => [
        'flat_rate' => 5.00, // what shipping costs
        'free_over' => 75.00, // orders with a subtotal at or above this ship for free
    ],

    'coupons' => [
        'valid_days' => 120, // how long a coupon works after it is issued
    ],

    'abandoned_cart' => [
        // How long a cart must sit untouched before we remind the customer.
        'after_hours' => (int) env('ABANDONED_CART_AFTER_HOURS', 24),
        // Carts untouched for longer than this are too old to remind about.
        'max_age_days' => 30,
        // Cleanup: how long a cart may sit untouched before `php artisan carts:prune` deletes it.
        'guest_cart_days' => 30,
        'user_cart_days' => 90,
    ],
];
