<?php

namespace App\Support;

use App\Models\Address;
use App\Models\AddressCategory;
use App\Models\User;

class AddressPresenter
{
    // Expects the address loaded with its 'category'.
    public static function card(Address $address): array
    {
        return [
            'id' => $address->id,
            'category' => ['id' => $address->category->id, 'name' => $address->category->name],
            'recipient_name' => $address->recipient_name,
            'phone' => $address->phone,
            'city' => $address->city,
            'district' => $address->district,
            'line' => $address->line,
            'postal_code' => $address->postal_code,
            'is_default' => $address->is_default,
        ];
    }

    // All of a user's addresses, default first, newest next.
    public static function forUser(User $user): array
    {
        return $user->addresses()
            ->with('category')
            ->orderByDesc('is_default')
            ->orderByDesc('id')
            ->get()
            ->map(fn(Address $address) => self::card($address))
            ->values()
            ->all();
    }

    // The categories this user can pick: the built-in ones first, then their own.
    // Each one says whether it is `taken`: a customer can have only ONE address per category,
    // so the form shows a taken category as "in use" instead of letting it be picked.
    public static function categoriesFor(User $user): array
    {
        // The ids of the categories the customer already has an address in.
        $takenIds = $user->addresses()->pluck('address_category_id');

        return AddressCategory::availableTo($user)
            ->orderByRaw('user_id is not null')
            ->orderBy('name')
            ->get(['id', 'name'])
            ->map(fn(AddressCategory $category) => [
                'id' => $category->id,
                'name' => $category->name,
                'taken' => $takenIds->contains($category->id),
            ])
            ->values()
            ->all();
    }
}
