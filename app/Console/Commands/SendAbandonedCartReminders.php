<?php

namespace App\Console\Commands;

use App\Mail\AbandonedCartReminder;
use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Product;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Mail;

// "--dry" lets you see who WOULD get an email without sending anything.
#[Signature('carts:remind {--dry : Only show who would get a reminder, send nothing}')]
#[Description('Email logged-in customers who left items in their cart')]
class SendAbandonedCartReminders extends Command
{
    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $afterHours = (int) config('store.abandoned_cart.after_hours', 24);
        $maxAgeDays = (int) config('store.abandoned_cart.max_age_days', 7);

        $carts = Cart::query()
            ->whereNotNull('user_id') // logged-in customers only (guest carts have a token, not a user)
            ->where('updated_at', '<=', now()->subHours($afterHours)) // untouched long enough
            ->where('updated_at', '>=', now()->subDays($maxAgeDays)) // but not ancient
            // Not reminded yet, OR the customer changed the cart AFTER the last reminder (a new abandonment).
            ->where(function ($query) {
                $query->whereNull('reminder_sent_at')
                    ->orWhereColumn('updated_at', '>', 'reminder_sent_at');
            })
            ->whereHas('items') // an empty cart (for example after checkout) has nothing to remind about
            ->whereHas('user', fn($user) => $user->whereNull('cart_reminders_opted_out_at')) // skip unsubscribed customers
            ->with(['user', 'items.variant.color.product']) // load everything now, so the loop below runs no extra queries
            ->get();

        // ONE query: which of the products in these carts may be bought right now (active AND not hidden by season)?
        $visibleIds = Product::visible()
            ->whereIn('products.id', $carts
                ->flatMap(fn(Cart $cart) => $cart->items->map(fn(CartItem $item) => $item->variant?->color?->product_id))
                ->filter()
                ->unique())
            ->pluck('products.id');

        $sent = 0;

        foreach ($carts as $cart) {
            // Keep only the items the customer could still buy today: the product is visible AND the size is in stock.
            $lines = $cart->items
                ->filter(fn(CartItem $item) => $item->variant?->color?->product
                    && $visibleIds->contains($item->variant->color->product_id)
                    && $item->variant->stock > 0)
                ->map(function (CartItem $item): array {
                    return [
                        'name' => $item->variant->color->product->name,
                        'color' => $item->variant->color->name,
                        'size' => $item->variant->size,
                        'quantity' => $item->quantity,
                        'line_total' => round($item->unitPrice() * $item->quantity, 2),
                    ];
                })
                ->values();

            // Nothing left to sell: skip this cart (no point emailing about unavailable items).
            if ($lines->isEmpty()) {
                continue;
            }

            $subtotal = round($lines->sum('line_total'), 2);

            if ($this->option('dry')) {
                $this->line(sprintf('%s: %d item(s), $%s', $cart->user->email, $lines->count(), number_format($subtotal, 2)));

                continue;
            }

            Mail::to($cart->user)->send(new AbandonedCartReminder($cart->user, $lines->all(), $subtotal));

            // Remember that we reminded. IMPORTANT: timestamps are switched off for this save, otherwise it would bump the cart's updated_at to "now", and our "changed after the reminder" check above would think the customer touched the cart again and send another email next hour.
            $cart->timestamps = false;
            $cart->update(['reminder_sent_at' => now()]);

            $sent++;
        }

        $this->info($this->option('dry') ? 'Dry run finished, nothing was sent.' : "Reminders queued: {$sent}");

        return self::SUCCESS;
    }
}
