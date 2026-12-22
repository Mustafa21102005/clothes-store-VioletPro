<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreReviewRequest;
use App\Models\Product;
use App\Models\Review;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class ProductReviewController extends Controller
{
    /**
     * Store a newly created resource in storage.
     */
    public function store(StoreReviewRequest $request, Product $product): RedirectResponse
    {
        $user = $request->user();

        // The rule: only customers whose order with this product was delivered can review it.
        if (! $user->hasReceived($product)) {
            throw ValidationException::withMessages([
                'rating' => 'You can review a product once an order that includes it has been delivered.',
            ]);
        }

        Review::updateOrCreate(
            ['user_id' => $user->id, 'product_id' => $product->id],
            $request->validated(),
        );

        return back();
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Request $request, Product $product): RedirectResponse
    {
        Review::where('user_id', $request->user()->id)->where('product_id', $product->id)->delete();

        return back();
    }
}
