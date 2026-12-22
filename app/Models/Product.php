<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable([
    'category_id',
    'name',
    'slug',
    'description',
    'base_price',
    'discount_price',
    'is_best_seller',
    'is_active',
])]
class Product extends Model
{
    /** @use HasFactory<\Database\Factories\ProductFactory> */
    use HasFactory, SoftDeletes;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'base_price' => 'decimal:2',
            'discount_price' => 'decimal:2',
            'is_best_seller' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function colors(): HasMany
    {
        return $this->hasMany(ProductColor::class);
    }

    public function variants(): HasManyThrough
    {
        return $this->hasManyThrough(ProductVariant::class, ProductColor::class);
    }

    public function images(): MorphMany
    {
        return $this->morphMany(Image::class, 'imageable')
            ->orderByDesc('is_primary')
            ->orderBy('id');
    }

    public function attributeValues(): BelongsToMany
    {
        return $this->belongsToMany(AttributeValue::class);
    }

    // A query scope: a reusable piece of query. Product::visible()->get() returns only what the store should show.
    // (A method named scopeSomething becomes Product::something().)
    public function scopeVisible(Builder $query): Builder
    {
        return $query->where('is_active', true)->where(function (Builder $q) {
            // Case 1: the product has NO season value at all, so it's never hidden by seasons.
            $q->whereDoesntHave('attributeValues', function (Builder $v) {
                $v->whereHas('attribute', fn(Builder $a) => $a->where('slug', 'season'));
            })
                // Case 2: it has at least one season value that is currently active.
                ->orWhereHas('attributeValues', function (Builder $v) {
                    $v->where('is_active', true)
                        ->whereHas('attribute', fn(Builder $a) => $a->where('slug', 'season'));
                });
        });
    }

    // A scope that adds two calculated columns to every product in the query:
    // rating_avg (the average stars) and rating_count (how many reviews), counting only visible reviews.
    // withAvg / withCount make MySQL calculate them inside the same query, so there is no extra query per product.
    public function scopeWithRatings(Builder $query): Builder
    {
        return $query->withAvg(['reviews as rating_avg' => fn($q) => $q->where('is_visible', true)], 'rating')
            ->withCount(['reviews as rating_count' => fn($q) => $q->where('is_visible', true)]);
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class);
    }
}
