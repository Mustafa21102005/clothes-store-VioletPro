<?php

use App\Models\Category;
use App\Models\Testimonial;
use Tests\Support\Store;

function homeProps(): array
{
    return test()->get(route('home'))->assertOk()->viewData('page')['props'];
}

function homeProduct(string $name, array $product = []): void
{
    Store::variant([], ['name' => $name, ...$product]);
}

function names(array $cards): array
{
    return collect($cards)->pluck('name')->all();
}

function testimonial(array $attributes = [], bool $real = true): Testimonial
{
    $order = $real ? Store::order(Store::customer()) : null;

    return Testimonial::forceCreate([
        'order_id' => $order?->id,
        'user_id' => $order?->user_id,
        'name' => 'Sam K.',
        'rating' => 5,
        'quote' => 'Lovely clothes.',
        'is_active' => true,
        ...$attributes,
    ]);
}

it('lists only visible best sellers', function () {
    homeProduct('Star', ['is_best_seller' => true]);
    homeProduct('Hidden Star', ['is_best_seller' => true, 'is_active' => false]);
    homeProduct('Plain');

    expect(names(homeProps()['best_sellers']))->toBe(['Star']);
});

it('puts the biggest discount first in the sale section', function () {
    homeProduct('Small Discount', ['base_price' => 100, 'discount_price' => 90]);
    homeProduct('Big Discount', ['base_price' => 100, 'discount_price' => 50]);
    homeProduct('Full Price');

    expect(names(homeProps()['on_sale']))->toBe(['Big Discount', 'Small Discount']);
});

it('shows a category section with its sub-category products, and skips empty ones', function () {
    $parent = Category::forceCreate(['name' => 'Parent', 'slug' => 'parent', 'is_active' => true]);
    $child = Category::forceCreate(['name' => 'Child', 'slug' => 'child', 'parent_id' => $parent->id, 'is_active' => true]);
    Category::forceCreate(['name' => 'Empty', 'slug' => 'empty', 'is_active' => true]);
    homeProduct('In Child', ['category_id' => $child->id]);

    $sections = collect(homeProps()['category_sections'])->keyBy('name');

    expect($sections)->toHaveKey('Parent')
        ->and($sections)->not->toHaveKey('Empty')
        ->and(names($sections['Parent']['products']))->toBe(['In Child']);
});

it('shows the banner only for a promo that is still live', function () {
    $promo = Store::coupon(['source' => 'promo', 'percent' => 15]);
    $promo->forceFill(['is_featured' => true])->save();

    expect(homeProps()['promo']['title'])->toBe('15% off your order');

    $promo->forceFill(['expires_at' => now()->subDay()])->save();
    expect(homeProps()['promo'])->toBeNull();

    $promo->forceFill(['expires_at' => null, 'max_uses' => 1, 'times_used' => 1])->save();
    expect(homeProps()['promo'])->toBeNull();
});

it('shows only good, visible testimonials, real ones before samples', function () {
    testimonial(['name' => 'Sample'], real: false);
    testimonial(['name' => 'Real']);
    testimonial(['name' => 'Hidden', 'is_active' => false]);
    testimonial(['name' => 'Low', 'rating' => 3]);
    testimonial(['name' => 'Empty', 'quote' => '']);

    expect(collect(homeProps()['testimonials'])->pluck('name')->values()->all())->toBe(['Real', 'Sample']);
});
