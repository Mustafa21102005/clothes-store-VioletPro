<?php

namespace App\Support;

use App\Models\Product;
use App\Models\ProductColor;
use Illuminate\Support\Facades\Storage;

// A "presenter" turns a model into the array a page needs.
// ProductPresenter::card($product), with no need to create an object first.
class ProductPresenter
{
    // Expects the product loaded with 'category' and 'colors.images', otherwise it would run extra queries.
    public static function card(Product $product): array
    {
        $finalPrice = $product->discount_price ?? $product->base_price;
        $image = $product->colors->first()?->images->first();

        return [
            'id' => $product->id,
            'name' => $product->name,
            'slug' => $product->slug,
            'category' => $product->category?->name,
            'base_price' => (float) $product->base_price,
            'final_price' => (float) $finalPrice,
            'on_sale' => $product->discount_price !== null,
            'discount_percent' => $product->discount_price !== null
                ? (int) round((1 - $product->discount_price / $product->base_price) * 100)
                : null,
            'colors' => $product->colors
                ->map(fn(ProductColor $c) => ['name' => $c->name, 'hex' => $c->hex])
                ->values(),
            'image' => $image ? Storage::disk('public')->url($image->path) : null,
            // null when the product has no reviews yet (or when the query didn't call withRatings()).
            'rating' => $product->rating_count
                ? ['average' => round((float) $product->rating_avg, 1), 'count' => (int) $product->rating_count]
                : null,
        ];
    }
}
