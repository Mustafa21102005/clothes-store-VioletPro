<?php

use App\Models\AddressCategory;
use Tests\Support\Store;

function builtInCategory(string $name): AddressCategory
{
    return AddressCategory::forceCreate(['user_id' => null, 'name' => $name]);
}

function addressData(array $overrides = []): array
{
    return [
        'phone' => '0501234567',
        'city' => 'Riyadh',
        'line' => 'Street 1',
        ...$overrides,
    ];
}

it('makes the first address the default and uses the account name', function () {
    $user = Store::customer(['name' => 'Omar Ali']);
    $category = builtInCategory('Test Home');

    $this->actingAs($user)
        ->post(route('addresses.store'), addressData(['address_category_id' => $category->id]))
        ->assertSessionHasNoErrors();

    $address = $user->addresses()->sole();
    expect($address->is_default)->toBeTrue()
        ->and($address->recipient_name)->toBe('Omar Ali');
});

it('creates a custom category from the typed name', function () {
    $user = Store::customer();

    $this->actingAs($user)
        ->post(route('addresses.store'), addressData(['new_category' => 'Beach House']))
        ->assertSessionHasNoErrors();

    expect($user->addresses()->sole()->category->name)->toBe('Beach House')
        ->and($user->addresses()->sole()->category->user_id)->toBe($user->id);
});

it('allows only one address per category', function () {
    $user = Store::customer();
    $data = addressData(['address_category_id' => builtInCategory('Test Home')->id]);

    $this->actingAs($user)->post(route('addresses.store'), $data);
    $this->post(route('addresses.store'), $data)->assertSessionHasErrors('address_category_id');

    expect($user->addresses()->count())->toBe(1);
});

it('moves the default and promotes another address when the default is deleted', function () {
    $user = Store::customer();
    $this->actingAs($user);

    foreach (['Test Home' => 'Street 1', 'Test Work' => 'Street 2'] as $name => $line) {
        $this->post(route('addresses.store'), addressData([
            'address_category_id' => builtInCategory($name)->id,
            'line' => $line,
        ]))->assertSessionHasNoErrors();
    }

    [$first, $second] = $user->addresses()->orderBy('id')->get()->all();

    $this->patch(route('addresses.default', $second));
    expect($first->fresh()->is_default)->toBeFalse()
        ->and($second->fresh()->is_default)->toBeTrue();

    $this->delete(route('addresses.destroy', $second));
    expect($first->fresh()->is_default)->toBeTrue();
});

it("does not let a customer touch someone else's address", function () {
    $owner = Store::customer();
    $this->actingAs($owner)->post(route('addresses.store'), addressData(['new_category' => 'Mine']));
    $address = $owner->addresses()->sole();

    $this->actingAs(Store::customer());

    $this->patch(route('addresses.default', $address))->assertNotFound();
    $this->delete(route('addresses.destroy', $address))->assertNotFound();
    expect($address->fresh())->not->toBeNull();
});
