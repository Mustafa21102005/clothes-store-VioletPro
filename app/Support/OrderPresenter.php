<?php

namespace App\Support;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OrderStatusHistory;
use Illuminate\Support\Facades\Storage;

class OrderPresenter
{
    // Expects the order loaded with its 'items'.
    public static function detail(Order $order): array
    {
        return [
            'id' => $order->id,
            'number' => $order->number,
            'status' => ['value' => $order->status->value, 'label' => $order->status->label()],
            'payment' => [
                'method' => $order->payment_method->label(),
                'status' => $order->payment_status->label(),
            ],
            'placed_at' => $order->created_at->toIso8601String(), // a standard date text the browser formats in the visitor's timezone
            'subtotal' => (float) $order->subtotal,
            'shipping_total' => (float) $order->shipping_total,
            'discount_total' => (float) $order->discount_total,
            'coupon_code' => $order->coupon_code,
            'total' => (float) $order->total,
            'notes' => $order->notes,
            'can_cancel' => $order->status->canBeCancelledByCustomer(),
            'timeline'   => self::timeline($order),
            'address' => [
                'label' => $order->shipping_label,
                'name' => $order->shipping_name,
                'phone' => $order->shipping_phone,
                'city' => $order->shipping_city,
                'district' => $order->shipping_district,
                'line' => $order->shipping_line,
                'postal_code' => $order->shipping_postal_code,
            ],
            'items' => $order->items->map(fn(OrderItem $item) => [
                'id' => $item->id,
                'product_name' => $item->product_name,
                'color' => ['name' => $item->color_name, 'hex' => $item->color_hex],
                'size' => $item->size,
                'quantity' => $item->quantity,
                'unit_price' => (float) $item->unit_price,
                'line_total' => (float) $item->line_total,
                'image' => $item->image_path ? Storage::disk('public')->url($item->image_path) : null,
            ])->values(),
        ];
    }

    // A shorter version for the "My orders" list. Expects the order loaded with its 'items'.
    public static function summary(Order $order): array
    {
        return [
            'id' => $order->id,
            'number' => $order->number,
            'status' => ['value' => $order->status->value, 'label' => $order->status->label()],
            'placed_at' => $order->created_at->toIso8601String(),
            'total' => (float) $order->total,
            'items_count' => (int) $order->items->sum('quantity'), // pieces, not lines: 2 shirts + 1 pant = 3
            // The first four pictures for the little thumbnails, and how many more there are.
            'images' => $order->items->take(4)
                ->map(fn(OrderItem $item) => $item->image_path ? Storage::disk('public')->url($item->image_path) : null)
                ->values(),
            'more' => max(0, $order->items->count() - 4),
        ];
    }

    // The timeline: what already happened, then what is still to come. Expects 'history' to be loaded.
    private static function timeline(Order $order): array
    {
        $events = $order->history->map(fn(OrderStatusHistory $h) => [
            'status' => $h->status,
            'at' => $h->created_at,
            'note' => $h->note,
        ]);

        // Orders placed before we had a history table have no rows: invent the first event from the order's own date.
        if ($events->isEmpty()) {
            $events = collect([['status' => OrderStatus::Pending, 'at' => $order->created_at, 'note' => null]]);
        }

        $timeline = $events->map(fn(array $e) => [
            'status' => $e['status']->value,
            'label' => $e['status']->timelineLabel(),
            'at' => $e['at']?->toIso8601String(),
            'note' => $e['note'],
            'state' => 'done',
        ])->values()->all();

        $last = array_key_last($timeline);   // the index of the final event

        if ($order->status === OrderStatus::Cancelled) {
            $timeline[$last]['state'] = 'cancelled'; // the story ends here: no upcoming steps
            return $timeline;
        }

        if ($order->status->isFinal()) {
            return $timeline; // delivered: everything is done
        }

        $timeline[$last]['state'] = 'current'; // where the order is right now

        // Add the steps still ahead, greyed out, so the customer sees the road to delivery.
        $reached = collect($timeline)->pluck('status');

        foreach (
            [
                OrderStatus::Pending,
                OrderStatus::Processing,
                OrderStatus::Shipped,
                OrderStatus::Delivered
            ] as $step
        ) {
            if (! $reached->contains($step->value)) {
                $timeline[] = [
                    'status' => $step->value,
                    'label' => $step->timelineLabel(),
                    'at' => null,
                    'note' => null,
                    'state' => 'upcoming',
                ];
            }
        }

        return $timeline;
    }
}
