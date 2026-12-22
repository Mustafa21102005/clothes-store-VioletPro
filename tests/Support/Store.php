<?php

namespace Tests\Support;

use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Models\Cart;
use App\Models\Category;
use App\Models\Coupon;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\ProductColor;
use App\Models\ProductVariant;
use App\Models\User;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class Store
{
    public static function customer(array $attributes = []): User
    {
        return User::factory()->create($attributes);
    }

    public static function admin(array $attributes = []): User
    {
        return User::factory()->create([...$attributes, 'is_admin' => true]);
    }

    // A buyable variant: category > product > color > size. $variant and $product override the defaults.
    public static function variant(array $variant = [], array $product = []): ProductVariant
    {
        $category = Category::forceCreate([
            'name' => 'Tops ' . Str::random(6), // unique: the categories table does not allow two with the same name
            'slug' => 'tops-' . Str::lower(Str::random(6)),
            'is_active' => true,
        ]);

        $product = Product::forceCreate(array_merge([
            'category_id' => $category->id,
            'name' => 'Test Shirt ' . Str::random(4),
            'slug' => 'test-shirt-' . Str::lower(Str::random(8)),
            'description' => 'A test product',
            'base_price' => 50,
            'discount_price' => null,
            'is_best_seller' => false,
            'is_active' => true,
        ], $product));

        $color = ProductColor::forceCreate([
            'product_id' => $product->id,
            'name' => 'Black',
            'hex' => '#000000',
        ]);

        return ProductVariant::forceCreate(array_merge([
            'product_color_id' => $color->id,
            'size' => 'M',
            'price' => null,
            'stock' => 10,
        ], $variant));
    }

    // An order saved directly (no checkout). $lines = [['variant' => ProductVariant, 'quantity' => 2], ...]
    public static function order(User $user, array $attributes = [], array $lines = []): Order
    {
        $order = Order::forceCreate(array_merge([
            'user_id' => $user->id,
            'status' => OrderStatus::Pending,
            'payment_method' => PaymentMethod::Cod,
            'payment_status' => PaymentStatus::Unpaid,
            'subtotal' => 100,
            'shipping_total' => 0,
            'discount_total' => 0,
            'total' => 100,
            'shipping_label' => 'Home',
            'shipping_name' => $user->name,
            'shipping_phone' => '0501234567',
            'shipping_city' => 'Riyadh',
            'shipping_district' => null,
            'shipping_line' => 'Street 1',
            'shipping_postal_code' => null,
        ], $attributes));

        foreach ($lines as $line) {
            $variant = $line['variant']->loadMissing('color.product');
            $unit = (float) ($variant->price ?? $variant->color->product->base_price);

            OrderItem::forceCreate([
                'order_id' => $order->id,
                'product_id' => $variant->color->product_id,
                'product_variant_id' => $variant->id,
                'product_name' => $variant->color->product->name,
                'color_name' => $variant->color->name,
                'color_hex' => $variant->color->hex,
                'size' => $variant->size,
                'image_path' => null,
                'unit_price' => $unit,
                'quantity' => $line['quantity'],
                'line_total' => round($unit * $line['quantity'], 2),
            ]);
        }

        return $order->fresh();
    }

    public static function coupon(array $attributes = []): Coupon
    {
        // times_used is not mass-assignable, so it is set separately.
        $coupon = Coupon::create(array_merge([
            'code' => 'TEST-' . Str::upper(Str::random(6)),
            'source' => 'admin',
            'percent' => 10,
        ], Arr::except($attributes, ['times_used'])));

        if (isset($attributes['times_used'])) {
            $coupon->forceFill(['times_used' => $attributes['times_used']])->save();
        }

        return $coupon;
    }

    // A cart (a customer's, or a guest's when $user is null) last touched $idleHours ago, with one item unless told otherwise.
    public static function cart(?User $user, int $idleHours, bool $withItem = true, ?ProductVariant $variant = null): Cart
    {
        $cart = Cart::create($user ? ['user_id' => $user->id] : ['token' => (string) Str::uuid()]);

        if ($withItem) {
            $cart->items()->create(['product_variant_id' => ($variant ?? self::variant())->id, 'quantity' => 1]);
        }

        // Eloquent would overwrite updated_at with "now", so the cart is aged with a plain query.
        DB::table('carts')->where('id', $cart->id)->update(['updated_at' => now()->subHours($idleHours)]);

        return $cart->fresh();
    }

    // The message of the validation error a callback throws (null if it did not throw).
    public static function failure(callable $callback, string $key = 'code'): ?string
    {
        try {
            $callback();
        } catch (ValidationException $e) {
            return $e->errors()[$key][0] ?? null;
        }

        return null;
    }

    // A Stripe event as JSON, and the headers Stripe would send with it (signed with $secret).
    public static function stripeEvent(string $type, array $object): string
    {
        return json_encode([
            'id' => 'evt_' . Str::random(8),
            'object' => 'event',
            'type' => $type,
            'data' => ['object' => $object],
        ]);
    }

    public static function stripeHeaders(string $payload, string $secret): array
    {
        $timestamp = time();

        return [
            'HTTP_STRIPE_SIGNATURE' => "t={$timestamp},v1=" . hash_hmac('sha256', "{$timestamp}.{$payload}", $secret),
            'CONTENT_TYPE' => 'application/json',
        ];
    }
}
