<?php

namespace App\Http\Controllers;

use App\Enums\OrderStatus;
use App\Http\Requests\StoreTestimonialRequest;
use App\Models\Order;
use Illuminate\Http\RedirectResponse;
use Illuminate\Validation\ValidationException;

class TestimonialController extends Controller
{
    /**
     * Store a newly created resource in storage.
     */
    public function store(StoreTestimonialRequest $request, Order $order): RedirectResponse
    {
        $user = $request->user();

        // Someone else's order looks like it doesn't exist (404), the same as the order page itself.
        abort_unless($order->user_id === $user->id, 404);

        // The rule: only a delivered order can get a testimonial.
        if ($order->status !== OrderStatus::Delivered) {
            throw ValidationException::withMessages([
                'rating' => 'You can share your experience once your order has been delivered.',
            ]);
        }

        // One per order. (The unique index on testimonials.order_id is the last safety net if two clicks arrive together.)
        if ($order->testimonial()->exists()) {
            throw ValidationException::withMessages([
                'rating' => 'You have already shared your experience for this order.',
            ]);
        }

        // Creating through the relation fills order_id for us.
        // The name is saved NOW in its public, shortened form ("Omar A."), never the full name.
        $order->testimonial()->create([
            ...$request->validated(), // rating and quote, and nothing else the browser might have sent
            'user_id' => $user->id,
            'name' => $user->publicName(),
        ]);

        return back();
    }
}
