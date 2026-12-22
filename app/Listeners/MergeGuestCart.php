<?php

namespace App\Listeners;

use App\Support\CartManager;

class MergeGuestCart
{
    /**
     * Create the event listener.
     */
    public function __construct(private CartManager $cart) {}

    /**
     * Handle the event.
     */
    public function handle(object $event): void
    {
        $this->cart->mergeGuestCart($event->user);
    }
}
