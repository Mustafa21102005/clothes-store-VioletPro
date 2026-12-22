<?php

use App\Enums\OrderStatus;
use App\Models\Review;
use Illuminate\Support\Facades\Mail;
use Tests\Support\Store;

beforeEach(fn() => Mail::fake());

// A customer with one order of one product in the given status.
function customerWithOrder(OrderStatus $status): array
{
    $user = Store::customer(['name' => 'Omar Ali']);
    $variant = Store::variant();
    $order = Store::order($user, ['status' => $status], [['variant' => $variant, 'quantity' => 1]]);

    return [$user, $variant->color->product, $order];
}

it('accepts a review only after delivery, and only one per product', function () {
    [$user, $product, $order] = customerWithOrder(OrderStatus::Shipped);
    $this->actingAs($user);
    $review = fn(int $rating) => $this->post(route('products.review.store', $product), [
        'rating' => $rating,
        'comment' => 'A really good shirt, fits well.',
    ]);

    $review(4)->assertSessionHasErrors('rating');
    expect(Review::count())->toBe(0);

    $order->update(['status' => OrderStatus::Delivered]);
    $review(4)->assertSessionHasNoErrors();
    $review(2)->assertSessionHasNoErrors();

    expect(Review::sole()->rating)->toEqual(2);

    $this->delete(route('products.review.destroy', $product));
    expect(Review::count())->toBe(0);
});

it('takes one testimonial for a delivered order, with a shortened name', function () {
    [$user,, $order] = customerWithOrder(OrderStatus::Delivered);
    $this->actingAs($user);
    $data = ['rating' => 5, 'quote' => 'Great quality and very fast delivery, thank you.'];

    $this->post(route('orders.testimonial.store', $order), $data)->assertSessionHasNoErrors();
    $this->post(route('orders.testimonial.store', $order), $data)->assertSessionHasErrors('rating');

    expect($order->testimonial()->count())->toBe(1)
        ->and($order->testimonial()->sole()->name)->toBe('Omar A.');
});

it('refuses a testimonial before delivery or for another customer', function () {
    [$user,, $order] = customerWithOrder(OrderStatus::Pending);
    $data = ['rating' => 5, 'quote' => 'Great quality and very fast delivery, thank you.'];

    $this->actingAs($user)->post(route('orders.testimonial.store', $order), $data)
        ->assertSessionHasErrors('rating');

    $this->actingAs(Store::customer())->post(route('orders.testimonial.store', $order), $data)
        ->assertNotFound();

    expect($order->testimonial()->count())->toBe(0);
});

it('saves a product to the wishlist once and removes it', function () {
    $user = Store::customer();
    $product = Store::variant()->color->product;
    $this->actingAs($user);

    $this->post(route('wishlist.store'), ['product_id' => $product->id]);
    $this->post(route('wishlist.store'), ['product_id' => $product->id]);
    expect($user->wishlist()->count())->toBe(1);

    $this->delete(route('wishlist.destroy', $product->id));
    expect($user->wishlist()->count())->toBe(0);
});

it('lets a customer cancel a pending order but not a processing one', function () {
    [$user,, $pending] = customerWithOrder(OrderStatus::Pending);
    $processing = Store::order($user, ['status' => OrderStatus::Processing]);
    $this->actingAs($user);

    $this->post(route('orders.cancel', $pending))->assertRedirect(route('orders.show', $pending));
    $this->post(route('orders.cancel', $processing));

    expect($pending->fresh()->status)->toBe(OrderStatus::Cancelled)
        ->and($processing->fresh()->status)->toBe(OrderStatus::Processing);
});
