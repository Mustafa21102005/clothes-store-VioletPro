<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['product_variant_id', 'quantity'])]
class CartItem extends Model
{
    /** @use HasFactory<\Database\Factories\CartItemFactory> */
    use HasFactory;

    // "$touches" tells Laravel: whenever a CartItem is created, updated or deleted, also update the parent cart's updated_at timestamp. That makes updated_at mean "the customer last touched the cart at this time".
    protected $touches = ['cart'];

    public function cart(): BelongsTo
    {
        return $this->belongsTo(Cart::class);
    }

    public function variant(): BelongsTo
    {
        return $this->belongsTo(ProductVariant::class, 'product_variant_id');
    }

    // The price of ONE unit right now: the variant's own price, else the product's sale price, else the product's normal price. (At checkout we will copy this number into the order.)
    public function unitPrice(): float
    {
        $product = $this->variant->color->product;

        return (float) ($this->variant->price ?? $product->discount_price ?? $product->base_price);
    }
}
