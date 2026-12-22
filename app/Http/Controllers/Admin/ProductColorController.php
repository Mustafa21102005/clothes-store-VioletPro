<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SaveColorRequest;
use App\Models\Product;
use App\Models\ProductColor;
use App\Support\ProductPhotos;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class ProductColorController extends Controller
{
    /**
     * Store a newly created resource in storage.
     */
    public function store(SaveColorRequest $request, Product $product): RedirectResponse
    {
        // Creating through the relation fills in product_id for us.
        $color = $product->colors()->create($request->validated());

        return back()->with('success', "{$color->name} added. Now add some photos.");
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(SaveColorRequest $request, Product $product, ProductColor $color): RedirectResponse
    {
        $color->update($request->validated());

        return back()->with('success', 'Color saved.');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Product $product, ProductColor $color): RedirectResponse
    {
        // A best seller must always keep at least one photo. If this color holds ALL of the product's photos,
        // deleting it would leave none, so refuse (the message appears as a toast through the flash "error").
        if (
            $product->is_best_seller
            && $color->images()->exists()
            && ProductPhotos::count($product, exceptColorId: $color->id) === 0
        ) {
            return back()->with('error', "{$color->name} has all the photos of this best seller. Add photos to another color first, or remove its best seller status.");
        }

        DB::transaction(function () use ($color) {
            // The photos are linked polymorphically, so the database can't remove them by itself.
            // We delete the FILES from disk, and then their rows.
            foreach ($color->images as $image) {
                Storage::disk('public')->delete($image->path);
            }

            $color->images()->reorder()->delete(); // reorder() clears the relation's built-in ordering, which a DELETE doesn't need

            // The color's sizes (product_variants) are removed by the database itself (cascade on delete).
            $color->delete();
        });

        $message = "{$color->name} was deleted.";

        // A visible product must always have something to buy.
        if ($product->is_active && ! $product->variants()->exists()) {
            $product->update(['is_active' => false]);
            $message .= ' The product was hidden because it has no sizes left.';
        }

        return back()->with('success', $message);
    }
}
