<?php

use App\Enums\OrderStatus;
use App\Models\Attribute;
use App\Models\AttributeValue;
use App\Models\Category;
use App\Models\Coupon;
use App\Models\CouponTier;
use App\Models\Product;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Tests\Support\Store;

beforeEach(function () {
    Mail::fake();
    Storage::fake('public');
    $this->actingAs(Store::admin());
});

function productData(array $overrides = []): array
{
    $category = Category::forceCreate(['name' => 'Form Category', 'slug' => 'form-category', 'is_active' => true]);

    return [
        'name' => 'New Jeans',
        'slug' => 'new-jeans',
        'category_id' => $category->id,
        'description' => 'Blue jeans',
        'base_price' => 60,
        ...$overrides,
    ];
}

it('creates a product hidden, even if the form asks for it to be live', function () {
    $this->post(route('admin.products.store'), productData(['is_active' => true, 'is_best_seller' => true]))
        ->assertSessionHasNoErrors();

    $product = Product::sole();
    expect($product->is_active)->toBeFalse()
        ->and($product->is_best_seller)->toBeFalse();
});

it('rejects a sale price that is not lower than the price', function () {
    $this->post(route('admin.products.store'), productData(['discount_price' => 60]))
        ->assertSessionHasErrors('discount_price');

    expect(Product::count())->toBe(0);
});

it('needs a size to show a product and a photo to make it a best seller', function () {
    $this->post(route('admin.products.store'), productData());
    $product = Product::sole();

    $this->patch(route('admin.products.flags', $product), ['is_active' => true])
        ->assertSessionHasErrors('is_active');

    $this->post(route('admin.products.colors.store', $product), ['name' => 'Blue', 'hex' => '#0000FF'])
        ->assertSessionHasNoErrors();
    $color = $product->colors()->sole();
    $this->post(route('admin.products.colors.variants.store', [$product, $color]), ['sizes' => ['M', 'L'], 'stock' => 4]);

    $this->patch(route('admin.products.flags', $product), ['is_active' => true])->assertSessionHasNoErrors();
    $this->patch(route('admin.products.flags', $product), ['is_best_seller' => true])
        ->assertSessionHasErrors('is_best_seller');

    $this->post(route('admin.products.colors.images.store', [$product, $color]), [
        'images' => [UploadedFile::fake()->image('a.jpg'), UploadedFile::fake()->image('b.jpg')],
    ])->assertSessionHasNoErrors();
    $this->patch(route('admin.products.flags', $product), ['is_best_seller' => true])->assertSessionHasNoErrors();

    expect($color->hex)->toBe('#0000ff')
        ->and($color->variants()->count())->toBe(2)
        ->and($color->images()->where('is_primary', true)->count())->toBe(1)
        ->and($product->fresh()->is_best_seller)->toBeTrue();
});

it('updates a size and refuses duplicates', function () {
    $variant = Store::variant();
    $color = $variant->color;
    $params = [$color->product, $color];

    $this->patch(route('admin.products.colors.variants.update', [...$params, $variant]), ['stock' => 7, 'price' => 45]);
    $this->post(route('admin.products.colors.variants.store', $params), ['sizes' => ['M']])
        ->assertSessionHasErrors('sizes');

    expect($variant->fresh()->stock)->toBe(7)
        ->and((float) $variant->fresh()->price)->toBe(45.0);
});

it('moves an order only along the allowed steps', function () {
    $order = Store::order(Store::customer());

    $this->patch(route('admin.orders.status', $order), ['status' => OrderStatus::Delivered->value]);
    expect($order->fresh()->status)->toBe(OrderStatus::Pending);

    $this->patch(route('admin.orders.status', $order), ['status' => OrderStatus::Processing->value]);
    expect($order->fresh()->status)->toBe(OrderStatus::Processing);
});

it('gives categories unique addresses and allows only two levels', function () {
    Category::forceCreate(['name' => 'Old Name', 'slug' => 'shirts', 'is_active' => true]);

    $this->post(route('admin.categories.store'), ['name' => 'Shirts', 'is_active' => true]);
    $main = Category::where('name', 'Shirts')->sole();
    expect($main->slug)->toBe('shirts-2');

    $this->post(route('admin.categories.store'), ['name' => 'Polo', 'parent_id' => $main->id, 'is_active' => true]);
    $child = Category::where('name', 'Polo')->sole();

    $this->post(route('admin.categories.store'), ['name' => 'Deeper', 'parent_id' => $child->id, 'is_active' => true])
        ->assertSessionHasErrors('parent_id');
});

it('adds attribute values once and applies a season preset', function () {
    $season = Attribute::firstOrCreate(['slug' => 'season'], ['name' => 'Season']);
    $fabric = Attribute::firstOrCreate(['slug' => 'fabric'], ['name' => 'Fabric']);
    $summer = AttributeValue::forceCreate(['attribute_id' => $season->id, 'value' => 'Summer', 'slug' => 'summer']);
    $winter = AttributeValue::forceCreate(['attribute_id' => $season->id, 'value' => 'Winter', 'slug' => 'winter']);

    $this->post(route('admin.attributes.values.store', $fabric), ['value' => 'Linen']);
    $this->post(route('admin.attributes.values.store', $fabric), ['value' => 'Linen'])
        ->assertSessionHasErrors('value');
    $this->post(route('admin.seasons.preset'), ['active' => ['summer']]);

    expect($fabric->values()->count())->toBe(1)
        ->and($summer->fresh()->is_active)->toBeTrue()
        ->and($winter->fresh()->is_active)->toBeFalse();
});

it('sends a gift coupon with a tidied code', function () {
    $customer = Store::customer();

    $this->post(route('admin.coupons.store'), [
        'user_id' => $customer->id,
        'code' => ' gift10 ',
        'percent' => 10,
        'days' => 30,
    ])->assertSessionHasNoErrors();

    expect(Coupon::where('code', 'GIFT10')->sole()->user_id)->toBe($customer->id);
});

it('creates promo codes and features only one at a time', function () {
    foreach (['ONE10', 'TWO10'] as $code) {
        $this->post(route('admin.coupons.promo.store'), [
            'code' => $code,
            'percent' => 10,
            'once_per_customer' => true,
        ])->assertSessionHasNoErrors();
    }
    [$one, $two] = Coupon::orderBy('id')->get()->all();

    $this->patch(route('admin.coupons.feature', $one), ['is_featured' => true]);
    $this->patch(route('admin.coupons.feature', $two), ['is_featured' => true]);

    expect($one->fresh()->is_featured)->toBeFalsy()
        ->and($two->fresh()->is_featured)->toBeTruthy();
});

it('does not allow two reward tiers at the same amount', function () {
    $data = ['min_subtotal' => 999, 'percent' => 10];

    $this->post(route('admin.coupons.tiers.store'), $data)->assertSessionHasNoErrors();
    $this->post(route('admin.coupons.tiers.store'), $data)->assertSessionHasErrors('min_subtotal');
    $this->put(route('admin.coupons.tiers.update', CouponTier::where('min_subtotal', 999)->sole()), [...$data, 'percent' => 15])
        ->assertSessionHasNoErrors();

    expect(CouponTier::where('min_subtotal', 999)->sole()->percent)->toEqual(15);
});
