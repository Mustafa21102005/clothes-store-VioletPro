<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'code',
    'user_id',
    'source',
    'percent',
    'max_discount',
    'min_subtotal',
    'expires_at',
    'used_at',
    'earned_from_order_id',
    'max_uses',
    'once_per_customer',
    'is_featured',
    'banner_title',
    'banner_text',
])]
class Coupon extends Model
{
    /** @use HasFactory<\Database\Factories\CouponFactory> */
    use HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'percent' => 'integer',
            'max_discount' => 'decimal:2',
            'min_subtotal' => 'decimal:2',
            'expires_at' => 'datetime',
            'used_at' => 'datetime',
            'max_uses' => 'integer',
            'times_used' => 'integer',
            'once_per_customer' => 'boolean',
            'is_featured' => 'boolean',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    // The orders that used this coupon (orders.coupon_id).
    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    // Three kinds of coupon (the `source` column):
    //   'auto'  -> a reward the customer earned, one use, theirs only
    //   'admin' -> a gift the admin sent, one use, theirs only
    //   'promo' -> a PUBLIC code like JOHN10: no owner, anyone can type it, and it can be used many times
    public function isPromo(): bool
    {
        return $this->source === 'promo';
    }

    // A promo is "used up" when it reached its limit. (A promo with no limit is never used up.)
    public function isExhausted(): bool
    {
        return $this->isPromo() && $this->max_uses !== null && $this->times_used >= $this->max_uses;
    }

    // Can customers really use this promo RIGHT NOW? The home page banner only shows live promos, so it never advertises a code that would be rejected at checkout. (No expiry date = never expires, so "!null" is true.)
    public function isLive(): bool
    {
        return $this->isPromo() && ! $this->isExhausted() && ! $this->expires_at?->isPast();
    }

    // Coupon::usableBy($user) returns the PERSONAL coupons this customer could use today
    // (they are shown as one-click suggestions at checkout): not used, not expired, and theirs.
    // Promo codes are left out on purpose: they are public, so they must be typed in, never suggested.
    public function scopeUsableBy(Builder $query, User $user): Builder
    {
        return $query->where('source', '!=', 'promo')
            ->whereNull('used_at')
            ->where(fn(Builder $q) => $q->whereNull('expires_at')->orWhere('expires_at', '>', now()))
            ->where(fn(Builder $q) => $q->whereNull('user_id')->orWhere('user_id', $user->id));
    }

    // How much money this coupon takes off a given subtotal.
    public function discountFor(float $subtotal): float
    {
        $discount = round($subtotal * $this->percent / 100, 2);

        if ($this->max_discount !== null) {
            $discount = min($discount, (float) $this->max_discount); // never more than the cap
        }

        return min($discount, $subtotal); // and never more than the subtotal itself
    }

    // Makes a unique code like "THANKS-K7M2XQ9P". The alphabet skips look-alike characters (0/O, 1/I).
    public static function generateCode(string $prefix): string
    {
        $alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';

        do {
            $suffix = '';

            for ($i = 0; $i < 8; $i++) {
                $suffix .= $alphabet[random_int(0, strlen($alphabet) - 1)];
            }

            $code = "{$prefix}-{$suffix}";
        } while (static::where('code', $code)->exists()); // in the very unlikely case it exists, try again

        return $code;
    }
}
