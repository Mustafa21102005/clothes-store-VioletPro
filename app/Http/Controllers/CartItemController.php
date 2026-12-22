<?php

namespace App\Http\Controllers;

use App\Models\CartItem;
use App\Http\Requests\StoreCartItemRequest;
use App\Http\Requests\UpdateCartItemRequest;
use App\Models\ProductVariant;
use App\Support\CartManager;
use Illuminate\Http\RedirectResponse;

class CartItemController extends Controller
{
    /**
     * Store a newly created resource in storage.
     */
    public function store(StoreCartItemRequest $request, CartManager $cart): RedirectResponse
    {
        $data = $request->validated();

        $cart->add(ProductVariant::findOrFail($data['variant_id']), $data['quantity']);

        return back();
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(
        UpdateCartItemRequest $request,
        CartItem $cartItem,
        CartManager $cart
    ): RedirectResponse {
        abort_unless($cart->owns($cartItem), 404);   // not your cart? Pretend it doesn't exist.

        $data = $request->validated();

        $cart->setQuantity($cartItem, $data['quantity']);

        return back();
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(CartItem $cartItem, CartManager $cart): RedirectResponse
    {
        abort_unless($cart->owns($cartItem), 404);

        $cartItem->delete();

        return back();
    }
}
