<?php

namespace App\Console\Commands;

use App\Models\Cart;
use App\Models\CartItem;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

// "--dry" counts what WOULD be deleted and deletes nothing, so you can check before the real run.
#[Signature('carts:prune {--dry : Only count what would be deleted, delete nothing}')]
#[Description('Delete old guest carts, long-untouched customer carts and old empty carts')]
class PruneStaleCarts extends Command
{
    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $guestCutoff = now()->subDays((int) config('store.abandoned_cart.guest_cart_days'));
        $userCutoff = now()->subDays((int) config('store.abandoned_cart.user_cart_days'));
        $emptyCutoff = now()->subDays(30);

        // The carts that may go, as ONE query. "fn () =>" makes it a small function that builds a fresh query each
        // time we call it, so the count and the delete below never share leftovers.
        $stale = fn() => Cart::query()->where(function ($query) use ($guestCutoff, $userCutoff, $emptyCutoff) {
            $query
                // 1. a guest cart (no user) nobody touched for 30 days
                ->where(fn($q) => $q->whereNull('user_id')->where('updated_at', '<', $guestCutoff))
                // 2. a customer's cart nobody touched for 90 days
                ->orWhere(fn($q) => $q->whereNotNull('user_id')->where('updated_at', '<', $userCutoff))
                // 3. an EMPTY cart (for example after checkout) untouched for 30 days
                ->orWhere(fn($q) => $q->doesntHave('items')->where('updated_at', '<', $emptyCutoff));
        });

        if ($this->option('dry')) {
            $this->info("Dry run: {$stale()->count()} cart(s) would be deleted.");

            return self::SUCCESS;
        }

        $deleted = 0;

        // chunkById works through the carts 500 at a time, so a huge table never loads into memory at once.
        // It is safe to delete rows while chunking by id.
        $stale()->chunkById(500, function ($carts) use (&$deleted) {
            $ids = $carts->pluck('id');

            // A transaction: a chunk's items and carts go together, so we never leave items without a cart.
            DB::transaction(function () use ($ids) {
                CartItem::whereIn('cart_id', $ids)->delete(); // the items first (the foreign key points from item to cart)
                Cart::whereIn('id', $ids)->delete();
            });

            $deleted += $ids->count();
        });

        $this->info("Deleted {$deleted} stale cart(s).");

        return self::SUCCESS;
    }
}
