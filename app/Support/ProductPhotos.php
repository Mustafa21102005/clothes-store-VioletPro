<?php

namespace App\Support;

use App\Models\Image;
use App\Models\Product;
use App\Models\ProductColor;

// Counts a product's photos. They belong to its COLORS (images.imageable = a product_color), not to the product itself.
// Used by the rule "a best seller needs at least one photo", in the places where photos or colors are deleted.
class ProductPhotos
{
    // How many photos the product has in all its colors. Pass a color id to leave that color out of the count
    // ("how many photos would be left if this color were deleted?").
    public static function count(Product $product, ?int $exceptColorId = null): int
    {
        $colorIds = $product->colors()
            ->when($exceptColorId, fn($query, $id) => $query->whereKeyNot($id))
            ->pluck('id');

        // getMorphClass() gives the short name from the morph map ("product_color"), which is what is stored in the table.
        // (We count with the Image model, not withCount(), because the images relation has a built-in orderBy.)
        return Image::query()
            ->where('imageable_type', (new ProductColor)->getMorphClass())
            ->whereIn('imageable_id', $colorIds)
            ->count();
    }
}
