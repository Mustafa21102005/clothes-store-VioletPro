<?php

namespace App\Http\Controllers;

use App\Actions\ChangeOrderStatus;
use App\Enums\OrderStatus;
use App\Models\Order;
use App\Support\OrderPresenter;
use App\Support\ReviewPresenter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;

class OrderController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request): Response
    {
        $orders = $request->user()
            ->orders()
            ->with('items') // the summary needs the items for the count and the thumbnails
            ->latest('id')
            ->paginate(8)
            ->through(fn(Order $order) => OrderPresenter::summary($order));

        return Inertia::render('orders/Index', ['orders' => $orders]);
    }

    /**
     * Display the specified resource.
     */
    public function show(Request $request, Order $order): Response
    {
        abort_unless($order->user_id === $request->user()->id, 404);

        // 'testimonial' is the customer's testimonial about this order (null if not written yet).
        $order->load(['items', 'history', 'testimonial']);

        $reviewItems = [];
        $canWriteTestimonial = false;

        // The review and testimonial forms only exist for delivered orders.
        if ($order->status === OrderStatus::Delivered) {
            // The customer's reviews for the products in this order, as [product_id => review].
            $mine = $request->user()->reviews()
                ->whereIn('product_id', $order->items->pluck('product_id')->filter())
                ->get()
                ->keyBy('product_id');

            // One row per DISTINCT product (the same product in two colors is one review).
            $reviewItems = $order->items
                ->filter(fn($item) => $item->product_id !== null)
                ->unique('product_id')
                ->map(fn($item) => [
                    'product_id' => $item->product_id,
                    'name' => $item->product_name,
                    'image' => $item->image_path ? Storage::disk('public')->url($item->image_path) : null,
                    'review' => $mine->has($item->product_id) ?
                        ReviewPresenter::mine($mine->get($item->product_id)) : null,
                ])
                ->values();

            // The form is offered only while there is no testimonial yet.
            $canWriteTestimonial = $order->testimonial === null;
        }

        return Inertia::render('orders/Show', [
            'order' => OrderPresenter::detail($order),
            'just_placed' => $request->boolean('placed') && $order->status === OrderStatus::Pending,
            'review_items' => $reviewItems,
            'testimonial' => $order->testimonial ? ReviewPresenter::testimonial($order->testimonial) : null,
            'can_write_testimonial' => $canWriteTestimonial,
        ]);
    }

    /**
     * Cancel the specified resource.
     */
    public function cancel(Request $request, Order $order, ChangeOrderStatus $changeStatus): RedirectResponse
    {
        abort_unless($order->user_id === $request->user()->id, 404);

        // byCustomer: true makes the action re-check, inside its lock, that the order is still Pending.
        $changeStatus->handle($order, OrderStatus::Cancelled, 'Cancelled by customer', byCustomer: true);

        return redirect()->route('orders.show', $order);
    }
}
