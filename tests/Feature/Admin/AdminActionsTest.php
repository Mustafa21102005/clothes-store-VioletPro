<?php

use App\Enums\OrderStatus;
use App\Models\Attribute;
use App\Models\AttributeValue;
use App\Models\CouponTier;
use App\Models\Review;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Store;

beforeEach(function () {
    Storage::fake('public');
    $this->actingAs(Store::admin());
});

function photo($color, bool $primary = false)
{
    $path = 'products/' . uniqid() . '.jpg';
    Storage::disk('public')->put($path, 'x');

    return $color->images()->create(['path' => $path, 'alt' => 'Photo', 'is_primary' => $primary]);
}

it('changes the main photo and promotes another when it is deleted', function () {
    $color = Store::variant()->color;
    $first = photo($color, true);
    $second = photo($color);
    $params = [$color->product, $color, $second];

    $this->patch(route('admin.products.colors.images.primary', $params));
    expect($second->fresh()->is_primary)->toBeTruthy()
        ->and($first->fresh()->is_primary)->toBeFalsy();

    $this->delete(route('admin.products.colors.images.destroy', $params));
    expect($first->fresh()->is_primary)->toBeTruthy();
    Storage::disk('public')->assertMissing($second->path);
});

it('keeps the last photo of a best seller', function () {
    $color = Store::variant([], ['is_best_seller' => true])->color;
    $image = photo($color, true);

    $this->delete(route('admin.products.colors.images.destroy', [$color->product, $color, $image]))
        ->assertSessionHas('error');
    $this->delete(route('admin.products.colors.destroy', [$color->product, $color]))
        ->assertSessionHas('error');

    expect($image->fresh())->not->toBeNull();
});

it('hides a product when its last size or color is removed', function (string $what) {
    $variant = Store::variant();
    $color = $variant->color;
    $product = $color->product;

    $what === 'size'
        ? $this->delete(route('admin.products.colors.variants.destroy', [$product, $color, $variant]))
        : $this->delete(route('admin.products.colors.destroy', [$product, $color]));

    expect($product->fresh()->is_active)->toBeFalse();
})->with(['size', 'color']);

it("cannot reach another product's color through the URL", function () {
    $mine = Store::variant()->color;
    $other = Store::variant()->color;

    $this->delete(route('admin.products.colors.destroy', [$mine->product, $other]))->assertNotFound();

    expect($other->fresh())->not->toBeNull();
});

it('soft deletes a product and keeps its category while it exists', function () {
    $product = Store::variant()->color->product;
    $category = $product->category;

    $this->delete(route('admin.products.destroy', $product));
    $this->assertSoftDeleted($product);

    $this->delete(route('admin.categories.destroy', $category))->assertSessionHasErrors('category');
    expect($category->fresh())->not->toBeNull();
});

it('shows and hides categories, reviews and testimonials', function () {
    $user = Store::customer();
    $product = Store::variant()->color->product;
    $category = $product->category;
    $review = Review::forceCreate(['user_id' => $user->id, 'product_id' => $product->id, 'rating' => 5, 'is_visible' => true]);
    $testimonial = Store::order($user)->testimonial()->create([
        'user_id' => $user->id,
        'name' => 'Omar A.',
        'rating' => 5,
        'quote' => 'Great quality and fast delivery.',
    ]);
    $testimonial->forceFill(['is_active' => true])->save();

    $this->patch(route('admin.categories.toggle', $category));
    $this->patch(route('admin.reviews.toggle', $review));
    $this->patch(route('admin.testimonials.toggle', $testimonial));

    expect($category->fresh()->is_active)->toBeFalsy()
        ->and($review->fresh()->is_visible)->toBeFalsy()
        ->and($testimonial->fresh()->is_active)->toBeFalsy();
});

it('keeps an attribute value that products use', function () {
    $fabric = Attribute::firstOrCreate(['slug' => 'fabric'], ['name' => 'Fabric']);
    $value = AttributeValue::forceCreate(['attribute_id' => $fabric->id, 'value' => 'Linen', 'slug' => 'linen']);
    $product = Store::variant()->color->product;
    $product->attributeValues()->attach($value->id);

    $this->delete(route('admin.attributes.values.destroy', $value))->assertSessionHasErrors('value');

    $product->attributeValues()->detach();
    $this->delete(route('admin.attributes.values.destroy', $value));
    expect($value->fresh())->toBeNull();
});

it('switches a season on and off, only from the seasons page', function () {
    $season = Attribute::firstOrCreate(['slug' => 'season'], ['name' => 'Season']);
    $winter = AttributeValue::forceCreate(['attribute_id' => $season->id, 'value' => 'Winter', 'slug' => 'winter']);

    $this->patch(route('admin.seasons.update', $winter), ['is_active' => false]);
    expect($winter->fresh()->is_active)->toBeFalse();

    $this->patch(route('admin.attributes.values.toggle', $winter))->assertNotFound();
});

it('keeps used coupons, ends promos and deletes reward tiers', function () {
    $used = Store::coupon(['user_id' => Store::customer()->id]);
    $used->forceFill(['used_at' => now()])->save();
    $promo = Store::coupon(['source' => 'promo']);
    $tier = CouponTier::forceCreate(['min_subtotal' => 999, 'percent' => 10]);

    $this->delete(route('admin.coupons.destroy', $used))->assertSessionHasErrors('coupon');
    $this->patch(route('admin.coupons.end', $promo));
    $this->delete(route('admin.coupons.tiers.destroy', $tier));

    expect($used->fresh())->not->toBeNull()
        ->and($promo->fresh()->expires_at)->not->toBeNull()
        ->and($tier->fresh())->toBeNull();
});

it('leaves cancelled orders out of the monthly sales', function () {
    $user = Store::customer();
    Store::order($user, ['total' => 100]);
    Store::order($user, ['total' => 40, 'status' => OrderStatus::Cancelled]);

    $this->get(route('admin.dashboard'))->assertInertia(fn(AssertableInertia $page) => $page
        ->where('stats.sales_month', fn($sales) => (float) $sales === 100.0));
});
