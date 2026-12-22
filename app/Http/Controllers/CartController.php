<?php

namespace App\Http\Controllers;

use App\Support\CartManager;
use Inertia\Inertia;
use Inertia\Response;

class CartController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(CartManager $cartManager): Response
    {
        // summary() returns ['lines' => ..., 'subtotal' => ..., 'has_issues' => ...], exactly the props the page expects.
        return Inertia::render('cart/Index', $cartManager->summary());
    }
}
