<?php

use App\Models\User;

test('guests can see the public home page', function () {
    $this->get(route('home'))->assertOk();
});

test('authenticated users can visit the home page', function () {
    $this->actingAs(User::factory()->create());

    $this->get(route('home'))->assertOk();
});
