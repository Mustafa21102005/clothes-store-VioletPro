<?php

namespace App\Enums;

enum PaymentMethod: string
{
    case Cod    = 'cod';
    case Stripe = 'stripe';

    public function label(): string
    {
        return match ($this) {
            self::Cod    => 'Cash on delivery',
            self::Stripe => 'Card payment',
        };
    }
}
