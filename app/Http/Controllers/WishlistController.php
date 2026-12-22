<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreWishlistItemRequest;
use App\Models\Product;
use App\Support\ProductPresenter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class WishlistController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request): Response
    {
        $products = $request->user()
            ->wishlist()
            ->visible()
            ->withRatings()
            ->with(['category:id,name', 'colors.images'])
            ->orderByPivot('created_at', 'desc') // sort by the link table's column: most recently saved first
            ->get()
            ->map(fn(Product $product) => ProductPresenter::card($product))
            ->values();

        return Inertia::render('wishlist/Index', ['products' => $products]);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(StoreWishlistItemRequest $request): RedirectResponse
    {
        // syncWithoutDetaching adds the product if it is missing and does NOTHING if it is already there,
        // so a double click can never create a duplicate or throw an error.
        $request->user()->wishlist()->syncWithoutDetaching([$request->validated('product_id')]);

        return back();
    }

    /**
     * Remove the specified resource from storage.
     *
     * The parameter is a plain int (not a Product model),
     * so a product that was hidden or soft-deleted can still be removed.
     */
    public function destroy(Request $request, int $product): RedirectResponse
    {
        $request->user()->wishlist()->detach($product); // detach removes the row from the link table

        return back();
    }
}
