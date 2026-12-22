<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['user_id', 'name'])]
class AddressCategory extends Model
{
    /** @use HasFactory<\Database\Factories\AddressCategoryFactory> */
    use HasFactory;

    // A scope: AddressCategory::availableTo($user) returns the built-in categories PLUS that user's own.
    // The closure groups the OR so it doesn't mix with other conditions added later.
    public function scopeAvailableTo(Builder $query, User $user): Builder
    {
        return $query->where(fn(Builder $q) => $q->whereNull('user_id')->orWhere('user_id', $user->id));
    }

    public function addresses(): HasMany
    {
        return $this->hasMany(Address::class);
    }
}
