<?php

namespace App\Actions;

use App\Enums\OrderStatus;
use App\Models\Coupon;
use App\Models\User;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class ResolveCoupon
{
    // $errorKey is the form field the message will appear under. $lock = true locks the coupon row, used when placing the order.
    public function handle(
        string $code,
        User $user,
        float $subtotal,
        string $errorKey = 'code',
        bool $lock = false
    ): Coupon {
        $coupon = Coupon::query()
            ->where('code', Str::upper(trim($code))) // "gift-abc" and "GIFT-ABC" are the same code (and so are "john10" and "JOHN10")
            ->when($lock, fn($query) => $query->lockForUpdate()) // when() adds the lock only if $lock is true
            ->first();

        // The same message for "doesn't exist" and "belongs to someone else", so nobody can find out which codes exist by trying them.
        // (A promo code has no owner, so it passes this check for everybody.)
        if (! $coupon || ($coupon->user_id !== null && $coupon->user_id !== $user->id)) {
            $this->fail($errorKey, 'This code is not valid.');
        }

        if ($coupon->isPromo()) {
            $this->checkPromoUsage($coupon, $user, $errorKey, $lock);
        } elseif ($coupon->used_at !== null) {
            // Rewards and gifts work once: a used_at stamp means they are spent.
            $this->fail($errorKey, 'This code has already been used.');
        }

        if ($coupon->expires_at?->isPast()) {
            $this->fail($errorKey, 'This code has expired.');
        }

        if ($subtotal < (float) $coupon->min_subtotal) {
            $this->fail($errorKey, 'This code needs an order of at least $' . number_format((float) $coupon->min_subtotal, 2) . '.');
        }

        return $coupon;
    }

    // The rules only a PROMO code has: a total usage limit, and "once per customer".
    private function checkPromoUsage(Coupon $coupon, User $user, string $errorKey, bool $lock): void
    {
        // times_used counts the non-cancelled orders that used it. When placing an order ($lock = true) this row
        // is locked, so two customers ordering at the same moment can't both take the last use.
        if ($coupon->isExhausted()) {
            $this->fail($errorKey, 'This code has reached its usage limit.');
        }

        if ($coupon->once_per_customer) {
            $alreadyUsed = $coupon->orders()
                ->where('user_id', $user->id)
                ->where('status', '!=', OrderStatus::Cancelled->value) // a cancelled order gives its use back
                // A locking read sees the very latest data, even inside a transaction that started a moment ago.
                ->when($lock, fn($query) => $query->lockForUpdate())
                ->count() > 0;

            if ($alreadyUsed) {
                $this->fail($errorKey, 'You have already used this code.');
            }
        }
    }

    // "never" tells PHP this method always ends by throwing, so the code after a fail() call is unreachable.
    private function fail(string $key, string $message): never
    {
        throw ValidationException::withMessages([$key => $message]);
    }
}
