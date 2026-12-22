<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\AddVariantsRequest;
use App\Http\Requests\Admin\UpdateVariantRequest;
use App\Models\Product;
use App\Models\ProductColor;
use App\Models\ProductVariant;
use Illuminate\Http\RedirectResponse;
use Illuminate\Validation\ValidationException;

class ProductVariantController extends Controller
{
    /**
     * Store a newly created resource in storage.
     */
    public function store(AddVariantsRequest $request, Product $product, ProductColor $color): RedirectResponse
    {
        $stock = (int) ($request->validated('stock') ?? 0);

        // For each requested size: find it, or create it. wasRecentlyCreated is true only when WE just created it, so filter() keeps exactly the sizes that were new.
        $created = collect($request->validated('sizes'))->filter(
            fn(string $size) => $color->variants()->firstOrCreate(['size' => $size], ['stock' => $stock])->wasRecentlyCreated
        );

        if ($created->isEmpty()) {
            throw ValidationException::withMessages(['sizes' => 'This color already has those sizes.']);
        }

        $count = $created->count();

        return back()->with('success', $count === 1 ? "Size {$created->first()} added." : "{$count} sizes added.");
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(
        UpdateVariantRequest $request,
        Product $product,
        ProductColor $color,
        ProductVariant $variant
    ): RedirectResponse {

        $variant->update($request->validated());

        return back();
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Product $product, ProductColor $color, ProductVariant $variant): RedirectResponse
    {
        // Customers who had this size in their cart lose that line, old orders keep their own copy of the details.
        $variant->delete();

        $message = "Size {$variant->size} removed.";

        // A visible product must always have something to buy.
        if ($product->is_active && ! $product->variants()->exists()) {
            $product->update(['is_active' => false]);
            $message .= ' The product was hidden because it has no sizes left.';
        }

        return back()->with('success', $message);
    }
}
