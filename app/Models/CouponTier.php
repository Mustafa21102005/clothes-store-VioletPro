<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['min_subtotal', 'percent', 'max_discount'])]
class CouponTier extends Model
{
    /** @use HasFactory<\Database\Factories\CouponTierFactory> */
    use HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'min_subtotal' => 'decimal:2',
            'max_discount' => 'decimal:2',
            'percent' => 'integer',
        ];
    }
}
