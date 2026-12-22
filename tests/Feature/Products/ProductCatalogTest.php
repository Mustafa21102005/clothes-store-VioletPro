<?php

use App\Models\Attribute;
use App\Models\AttributeValue;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Support\Str;
use Tests\Support\Store;

function makeProduct(string $name, array $product = [], array $variant = []): Product
{
    return Store::variant($variant, ['name' => $name, ...$product])->color->product;
}

function tagProduct(Product $product, string $group, string $value, bool $active = true): void
{
    $attribute = Attribute::firstOrCreate(['slug' => $group], ['name' => Str::title($group)]);

    $attributeValue = AttributeValue::where('attribute_id', $attribute->id)->where('slug', $value)->first()
        ?? AttributeValue::forceCreate([
            'attribute_id' => $attribute->id,
            'value' => Str::title($value),
            'slug' => $value,
            'is_active' => $active,
        ]);

    $product->attributeValues()->attach($attributeValue->id);
}

// The product names on the listing page, in the order shown.
function listedNames(array $query = []): array
{
    $response = test()->get(route('products.index', $query))->assertOk();

    return collect($response->viewData('page')['props']['products']['data'])->pluck('name')->all();
}

it('hides a product only when all its seasons are switched off', function () {
    makeProduct('No Season');
    tagProduct(makeProduct('Summer Item'), 'season', 'summer');
    $winter = makeProduct('Winter Item');
    tagProduct($winter, 'season', 'winter', active: false);
    $both = makeProduct('Both Seasons');
    tagProduct($both, 'season', 'summer');
    tagProduct($both, 'season', 'winter', active: false);
    makeProduct('Switched Off', ['is_active' => false]);

    expect(Product::visible()->pluck('name')->sort()->values()->all())
        ->toBe(['Both Seasons', 'No Season', 'Summer Item']);

    $this->get(route('products.show', $winter->slug))->assertNotFound();
});

it('includes child categories when filtering by the parent', function () {
    $parent = Category::forceCreate(['name' => 'Parent', 'slug' => 'parent', 'is_active' => true]);
    $child = Category::forceCreate(['name' => 'Child', 'slug' => 'child', 'parent_id' => $parent->id, 'is_active' => true]);
    makeProduct('Inside', ['category_id' => $child->id]);
    makeProduct('Outside');

    expect(listedNames(['category' => 'parent']))->toBe(['Inside']);
});

it('filters by attribute and color', function () {
    $denim = makeProduct('Denim One');
    tagProduct($denim, 'fabric', 'denim');
    $red = makeProduct('Red One');
    $red->colors->first()->forceFill(['name' => 'Red'])->save();

    expect(listedNames(['attr' => ['fabric' => ['denim']]]))->toBe(['Denim One'])
        ->and(listedNames(['color' => ['Red']]))->toBe(['Red One']);
});

it('only matches a size that is in stock', function () {
    makeProduct('Available', variant: ['size' => 'L']);
    makeProduct('Sold Out', variant: ['size' => 'L', 'stock' => 0]);

    expect(listedNames(['size' => ['L']]))->toBe(['Available']);
});

it('filters and sorts by the price the customer pays', function () {
    makeProduct('Full Price', ['base_price' => 60]);
    makeProduct('On Sale', ['base_price' => 100, 'discount_price' => 40]);

    expect(listedNames(['sort' => 'price_asc']))->toBe(['On Sale', 'Full Price'])
        ->and(listedNames(['max_price' => 50]))->toBe(['On Sale'])
        ->and(listedNames(['on_sale' => 1]))->toBe(['On Sale']);
});

it('labels search results and hides inactive products from customers', function () {
    makeProduct('Zebra Ready');
    makeProduct('Zebra Empty', variant: ['stock' => 0]);
    tagProduct(makeProduct('Zebra Winter'), 'season', 'winter', active: false);
    makeProduct('Zebra Hidden', ['is_active' => false]);

    $search = fn() => collect($this->getJson(route('search.suggest', ['q' => 'Zebra']))->assertOk()->json('products'))
        ->pluck('availability', 'name')->all();

    expect($search())->toEqual([
        'Zebra Ready' => 'available',
        'Zebra Empty' => 'out_of_stock',
        'Zebra Winter' => 'out_of_season',
    ]);

    $this->actingAs(Store::admin());

    expect($search())->toHaveKey('Zebra Hidden', 'hidden');
});

it('returns nothing for an empty search', function () {
    makeProduct('Anything');

    $this->getJson(route('search.suggest', ['q' => '']))->assertOk()->assertJson(['total' => 0]);
});
