<?php

use Database\Seeders\AttributeSeeder;
use Illuminate\Support\Facades\Route;
use Tests\Support\Store;

// Every admin route as [method, address, has no parameters]. Parameters like {order} become 1:
// the record doesn't have to exist for the access checks below.
function adminEndpoints(): array
{
    return collect(Route::getRoutes()->getRoutes())
        ->filter(fn($route) => str_starts_with((string) $route->getName(), 'admin.'))
        ->map(fn($route) => [
            'method' => collect($route->methods())->first(fn($method) => $method !== 'HEAD'),
            'uri' => '/' . preg_replace('/\{[^}]+\}/', '1', $route->uri()),
            'plain' => ! str_contains($route->uri(), '{'),
        ])
        ->values()
        ->all();
}

it('sends guests to the login page on every admin page', function () {
    $failures = collect(adminEndpoints())
        ->filter(fn($e) => $e['method'] === 'GET' && $e['plain'])
        ->map(fn($e) => $e['uri'] . ' -> ' . $this->call('GET', $e['uri'])->status())
        ->reject(fn($line) => str_ends_with($line, '-> 302'))
        ->values()->all();

    expect($failures)->toBe([]);
});

it('hides every admin page from a customer (404, as if it did not exist)', function () {
    $this->actingAs(Store::customer());

    $failures = collect(adminEndpoints())
        ->map(fn($e) => "{$e['method']} {$e['uri']} -> " . $this->call($e['method'], $e['uri'])->status())
        ->reject(fn($line) => str_ends_with($line, '-> 404'))
        ->values()->all();

    expect($failures)->toBe([]); // lists any page or action a customer could reach
});

it('lets an admin open every admin page', function () {
    // The Seasons page needs the "Season" attribute, which the seeder creates (a real store has it from db:seed).
    $this->seed(AttributeSeeder::class);

    $this->actingAs(Store::admin());

    $failures = collect(adminEndpoints())
        ->filter(fn($e) => $e['method'] === 'GET' && $e['plain'])
        ->map(fn($e) => $e['uri'] . ' -> ' . $this->call('GET', $e['uri'])->status())
        ->reject(fn($line) => str_ends_with($line, '-> 200'))
        ->values()->all();

    expect($failures)->toBe([]);
});
