<?php

use Inertia\Testing\AssertableInertia as Assert;
use Tests\Support\Store;

it('lists customers but never admins', function () {
    $admin = Store::admin(['name' => 'Boss Admin']);
    Store::customer(['name' => 'Alice']);
    Store::customer(['name' => 'Bob']);

    $this->actingAs($admin)->get(route('admin.customers.index'))
        ->assertInertia(fn(Assert $page) => $page
            ->component('admin/customers/Index')
            ->has('customers.data', 2)
            ->where('stats.total', 2));
});

it('searches by name, email and phone', function () {
    $admin = Store::admin();
    Store::customer(['name' => 'Alice Smith', 'email' => 'alice@mail.test', 'phone' => '0555111222']);
    Store::customer(['name' => 'Bob Jones', 'email' => 'bob@mail.test', 'phone' => '0566333444']);

    foreach (['alice', 'bob@mail', '0555111'] as $term) {
        $this->actingAs($admin)->get(route('admin.customers.index', ['search' => $term]))
            ->assertInertia(fn(Assert $page) => $page->has('customers.data', 1));
    }
});

it('separates customers who ordered from those who never did', function () {
    $admin = Store::admin();
    $buyer = Store::customer(['name' => 'Buyer']);
    Store::customer(['name' => 'Browser']);
    Store::order($buyer);

    $this->actingAs($admin)->get(route('admin.customers.index', ['orders' => 'with']))
        ->assertInertia(fn(Assert $page) => $page
            ->has('customers.data', 1)
            ->where('customers.data.0.name', 'Buyer'));

    $this->actingAs($admin)->get(route('admin.customers.index', ['orders' => 'none']))
        ->assertInertia(fn(Assert $page) => $page
            ->has('customers.data', 1)
            ->where('customers.data.0.name', 'Browser'));
});

it('counts every order but does not count cancelled ones in the total ordered', function () {
    $admin = Store::admin();
    $alice = Store::customer(['name' => 'Alice']);
    Store::order($alice, ['subtotal' => 100, 'total' => 100]);
    Store::order($alice, ['status' => App\Enums\OrderStatus::Cancelled, 'subtotal' => 50, 'total' => 50]);

    $this->actingAs($admin)->get(route('admin.customers.index'))
        ->assertInertia(fn(Assert $page) => $page
            ->where('customers.data.0.orders_count', 2)
            ->where('customers.data.0.total_spent', fn($value) => (float) $value === 100.0));
});

it('can sort by the highest spend', function () {
    $admin = Store::admin();
    $small = Store::customer(['name' => 'Small']);
    $big = Store::customer(['name' => 'Big']);
    Store::order($small, ['total' => 30]);
    Store::order($big, ['total' => 400]);

    $this->actingAs($admin)->get(route('admin.customers.index', ['sort' => 'spent']))
        ->assertInertia(fn(Assert $page) => $page
            ->where('customers.data.0.name', 'Big')
            ->where('customers.data.1.name', 'Small'));
});

it('shows one customer with their own orders only', function () {
    $admin = Store::admin();
    $alice = Store::customer(['name' => 'Alice', 'email' => 'alice@mail.test']);
    $bob = Store::customer();
    Store::order($alice, ['total' => 100]);
    Store::order($alice, ['total' => 60]);
    Store::order($bob, ['total' => 999]); // must not show up on Alice's page

    $this->actingAs($admin)->get(route('admin.customers.show', $alice))
        ->assertInertia(fn(Assert $page) => $page
            ->component('admin/customers/Show')
            ->where('customer.email', 'alice@mail.test')
            ->has('orders', 2)
            ->where('summary.orders_count', 2)
            ->where('summary.total_spent', fn($value) => (float) $value === 160.0)
            ->where('summary.average_order', fn($value) => (float) $value === 80.0));
});
