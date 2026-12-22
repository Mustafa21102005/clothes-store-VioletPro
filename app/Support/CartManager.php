<?php

namespace App\Support;

use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Product;
use App\Models\ProductVariant;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class CartManager
{
    // the session key that holds a guest's cart id
    private const TOKEN_KEY = 'cart_token';

    // the most of one variant a customer can order (same limit as the product page)
    public const MAX_PER_LINE = 10;

    // the cart found for this request, remembered so we query once
    private ?Cart $cart = null;

    // have we already looked for it? (a null cart is also a result)
    private bool $resolved = false;

    // Finds the current cart WITHOUT creating one, so people just browsing don't fill the database with empty carts.
    public function current(): ?Cart
    {
        if ($this->resolved) {
            return $this->cart;
        }

        $this->resolved = true;

        if ($user = auth()->user()) {
            return $this->cart = Cart::where('user_id', $user->id)->first();
        }

        $token = session(self::TOKEN_KEY);

        return $this->cart = $token
            ? Cart::where('token', $token)->whereNull('user_id')->first()
            : null;
    }

    // Same, but creates the cart the first time something is added.
    public function currentOrCreate(): Cart
    {
        if ($cart = $this->current()) {
            return $cart;
        }

        if ($user = auth()->user()) {
            $cart = Cart::create(['user_id' => $user->id]);
        } else {
            $token = (string) Str::uuid();
            session([self::TOKEN_KEY => $token]);
            $cart = Cart::create(['token' => $token]);
        }

        $this->resolved = true;

        return $this->cart = $cart;
    }

    // The number shown on the header's cart icon: the total quantity of everything in the cart.
    public function count(): int
    {
        return (int) ($this->current()?->items()->sum('quantity') ?? 0);
    }

    // Everything a page needs to show the cart: the lines (with warnings) and the subtotal.
    public function summary(): array
    {
        $items = $this->current()
            ?->items()
            ->with(['variant.color.product', 'variant.color.images'])
            ->orderBy('id')
            ->get() ?? collect();

        // A deleted product loads as null: skip those rows instead of crashing.
        $items = $items
            ->filter(fn(CartItem $item) => $item->variant->color->product !== null)
            ->values();

        // One query: which of these products may be bought right now? (active AND not hidden by the season rule)
        $visibleIds = Product::visible()
            ->whereIn('products.id', $items->map(fn(CartItem $item) => $item->variant->color->product_id)
                ->unique())->pluck('products.id');

        $lines = $items->map(function (CartItem $item) use ($visibleIds): array {
            $variant = $item->variant;
            $color   = $variant->color;
            $product = $color->product;

            $unit  = $item->unitPrice();
            $max   = min($variant->stock, self::MAX_PER_LINE);
            $image = $color->images->first();

            $issue = match (true) {
                ! $visibleIds->contains($product->id), $variant->stock < 1 => 'This item is no longer available. Please remove it.',
                $item->quantity > $max => "Only {$max} left in stock. Please lower the quantity.",
                default => null,
            };

            return [
                'id' => $item->id,
                'quantity' => $item->quantity,
                'stock' => $variant->stock,
                'max' => $max,
                'size' => $variant->size,
                'color' => ['name' => $color->name, 'hex' => $color->hex],
                'product' => ['name' => $product->name, 'slug' => $product->slug],
                'image' => $image ? Storage::disk('public')->url($image->path) : null,
                'unit_price' => $unit,
                'line_total' => round($unit * $item->quantity, 2),
                'issue' => $issue,
            ];
        })->values();

        return [
            'lines' => $lines,
            'subtotal' => round($lines->sum('line_total'), 2),
            'has_issues' => $lines->contains(fn(array $line) => $line['issue'] !== null),
        ];
    }

    // The most the customer can have of this variant: its stock, but never more than MAX_PER_LINE.
    private function limitFor(ProductVariant $variant): int
    {
        return min($variant->stock, self::MAX_PER_LINE);
    }

    // The message used when a quantity is too high.
    private function limitMessage(ProductVariant $variant, int $limit): string
    {
        return $limit === $variant->stock
            ? "Only {$limit} left in stock."
            : 'You can order at most ' . self::MAX_PER_LINE . ' of one item.';
    }

    public function add(ProductVariant $variant, int $quantity): CartItem
    {
        $variant->loadMissing('color.product');

        // A hidden or deleted product can't be bought, even if someone sends its id by hand.
        if (! Product::visible()->where('products.id', $variant->color->product_id)->exists()) {
            throw ValidationException::withMessages(['variant_id' => 'This product is not available.']);
        }

        if ($variant->stock < 1) {
            throw ValidationException::withMessages(['quantity' => 'Sorry, this size is sold out.']);
        }

        $cart   = $this->currentOrCreate();
        $item   = $cart->items()->where('product_variant_id', $variant->id)->first();
        $inCart = $item?->quantity ?? 0;
        $limit  = $this->limitFor($variant);

        if ($inCart + $quantity > $limit) {
            $prefix = $inCart > 0 ? "You already have {$inCart} in your cart. " : '';

            throw ValidationException::withMessages([
                'quantity' => $prefix . $this->limitMessage($variant, $limit),
            ]);
        }

        if ($item) {
            $item->update(['quantity' => $inCart + $quantity]);

            return $item;
        }

        return $cart->items()->create(['product_variant_id' => $variant->id, 'quantity' => $quantity]);
    }

    public function setQuantity(CartItem $item, int $quantity): void
    {
        $item->loadMissing('variant');
        $limit = $this->limitFor($item->variant);

        if ($quantity > $limit) {
            throw ValidationException::withMessages(['quantity' => $this->limitMessage($item->variant, $limit)]);
        }

        $item->update(['quantity' => $quantity]);
    }

    // Does this line belong to the cart of the current visitor? (Stops people editing other people's carts.)
    public function owns(CartItem $item): bool
    {
        $cart = $this->current();

        return $cart !== null && $cart->id === $item->cart_id;
    }

    // Called right after a login: moves the guest's items into the user's own cart.
    public function mergeGuestCart(Authenticatable $user): void
    {
        $token = session(self::TOKEN_KEY);

        if (! $token) {
            return;
        }

        $guest = Cart::where('token', $token)->whereNull('user_id')->first();

        session()->forget(self::TOKEN_KEY);
        $this->cart = null;
        $this->resolved = false;

        if (! $guest) {
            return;
        }

        $userCart = Cart::firstOrCreate(['user_id' => $user->getAuthIdentifier()]);

        // A transaction: either every item moves or none does, so we never lose half a cart.
        DB::transaction(function () use ($guest, $userCart) {
            foreach ($guest->items()->with('variant')->get() as $guestItem) {
                $limit = $this->limitFor($guestItem->variant);

                if ($limit < 1) {
                    continue;
                }

                $existing = $userCart->items()
                    ->where('product_variant_id', $guestItem->product_variant_id)
                    ->first();

                // If the user already had this variant, add the quantities, but respect the limit.
                $quantity = min(($existing?->quantity ?? 0) + $guestItem->quantity, $limit);

                if ($existing) {
                    $existing->update(['quantity' => $quantity]);
                } else {
                    $userCart->items()->create([
                        'product_variant_id' => $guestItem->product_variant_id,
                        'quantity'           => $quantity,
                    ]);
                }
            }

            $guest->delete();
        });
    }
}
