<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProductIndexRequest;
use App\Models\Product;
use App\Models\Attribute;
use App\Models\Category;
use App\Models\Image;
use App\Models\ProductColor;
use App\Models\ProductVariant;
use App\Models\Review;
use App\Support\CartManager;
use App\Support\ProductPresenter;
use App\Support\ReviewPresenter;
use App\Support\Sizes;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;

class ProductController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(ProductIndexRequest $request): Response
    {
        $filters = $request->validated();

        $query = Product::query()
            ->visible()
            ->withRatings()
            ->with(['category:id,name', 'colors.images']);

        $this->applyFilters($query, $filters, $request);
        $this->applySort($query, $filters['sort'] ?? 'newest');

        $products = $query
            ->paginate(12)
            ->withQueryString() // page links keep the active filters (?page=2&category=jeans)
            ->through(fn(Product $product) => ProductPresenter::card($product)); // reshape each product into the small array the page needs

        return Inertia::render('products/Index', [
            'products' => $products,
            'filters' => (object) $filters,
            'sidebar' => $this->sidebar(),
        ]);
    }

    private function applyFilters(Builder $query, array $filters, ProductIndexRequest $request): void
    {
        // CATEGORY: choosing "Tops" must also show T-shirts, Polos, etc.
        if (! empty($filters['category'])) {
            $category = Category::where('slug', $filters['category'])->first();
            $ids = $category->children()->pluck('id')->push($category->id); // the ids of its children plus its own id
            $query->whereIn('category_id', $ids);
        }

        // ATTRIBUTES (fabric, fit, season, occasion).
        // $attributeSlug is "fabric" and $valueSlugs is ["denim", "wool"].
        foreach ($filters['attr'] ?? [] as $attributeSlug => $valueSlugs) {
            $query->whereHas('attributeValues', function (Builder $values) use ($attributeSlug, $valueSlugs) {
                $values->whereIn('attribute_values.slug', $valueSlugs)
                    ->whereHas('attribute', fn(Builder $a) => $a->where('slug', $attributeSlug));
            });
        }

        // COLOR: keep products that have at least one of the chosen colors.
        if (! empty($filters['color'])) {
            $query->whereHas('colors', fn(Builder $c) => $c->whereIn('product_colors.name', $filters['color']));
        }

        // SIZE: keep products that have one of these sizes WITH stock left.
        // A size that is sold out would be a useless result, so stock > 0 is required.
        if (! empty($filters['size'])) {
            $query->whereHas('variants', fn(Builder $v) => $v
                ->whereIn('product_variants.size', $filters['size'])
                ->where('product_variants.stock', '>', 0));
        }

        // PRICE: compare against the price the customer pays.
        // COALESCE(a, b) returns a when it is not null, otherwise b,
        // so it reads: "the discount price if there is one, else the base price".
        $price = 'COALESCE(products.discount_price, products.base_price)';

        if (isset($filters['min_price'])) {
            $query->whereRaw("$price >= ?", [$filters['min_price']]); // ? is a placeholder: the value is bound safely (no SQL injection)
        }

        if (isset($filters['max_price'])) {
            $query->whereRaw("$price <= ?", [$filters['max_price']]);
        }

        // ON SALE: a product is on offer when discount_price is filled in.
        if ($request->boolean('on_sale')) {
            $query->whereNotNull('products.discount_price');
        }
    }

    private function applySort(Builder $query, string $sort): void
    {
        // The extra orderBy on id breaks ties, so a product can't appear on two pages while paginating.
        match ($sort) {
            'price_asc' => $query->orderByRaw('COALESCE(products.discount_price, products.base_price) asc')
                ->orderBy('products.id'),

            'price_desc' => $query->orderByRaw('COALESCE(products.discount_price, products.base_price) desc')
                ->orderBy('products.id'),

            'best_selling' => $query->orderByDesc('products.is_best_seller')->orderByDesc('products.id'),

            default => $query->orderByDesc('products.id'),
        };
    }

    // Everything the filter sidebar needs, loaded from the database so new data appears automatically.
    private function sidebar(): array
    {
        // Top-level categories, each with its active children.
        $categories = Category::query()
            ->whereNull('parent_id')
            ->where('is_active', true)
            ->with(['children' => fn($q) => $q->where('is_active', true)->orderBy('name')])
            ->orderBy('name')
            ->get()
            ->map(fn(Category $c) => [
                'name' => $c->name,
                'slug' => $c->slug,
                'children' => $c->children->map(fn(Category $child) => [
                    'name' => $child->name,
                    'slug' => $child->slug,
                ])->values(),
            ]);

        // Filterable attribute groups with only their ACTIVE values.
        // When the admin switches "Winter" off, it disappears from the sidebar by itself.
        $attributes = Attribute::query()
            ->where('is_filterable', true)
            ->with(['values' => fn($q) => $q->where('is_active', true)->orderBy('id')])
            ->orderBy('id')
            ->get()
            ->map(fn(Attribute $a) => [
                'name'   => $a->name,
                'slug'   => $a->slug,
                'values' => $a->values->map(fn($v) => ['value' => $v->value, 'slug' => $v->slug])->values(),
            ]);

        // Every distinct color (name + hex) used by any product, for the swatches.
        $colors = ProductColor::query()
            ->select('name', 'hex')
            ->distinct()
            ->orderBy('name')
            ->get()
            ->map(fn(ProductColor $c) => ['name' => $c->name, 'hex' => $c->hex]);

        // Sizes in a sensible order (S, M, L... then waist numbers), not alphabetical.
        // intersect() keeps only the sizes that really exist in the database.
        $existingSizes = ProductVariant::query()->distinct()->pluck('size');
        $sizes = collect(Sizes::ALL)
            ->intersect($existingSizes)
            ->values();

        // Lowest and highest price the customer would pay, to size the price slider later.
        $range = Product::query()
            ->visible()
            ->selectRaw('MIN(COALESCE(discount_price, base_price)) as min_price, MAX(COALESCE(discount_price, base_price)) as max_price')
            ->first();

        return [
            'categories' => $categories,
            'attributes' => $attributes,
            'colors' => $colors,
            'sizes' => $sizes,
            'price_range' => [
                'min' => (int) floor($range->min_price ?? 0),
                'max' => (int) ceil($range->max_price ?? 0),
            ],
        ];
    }

    /**
     * Display the specified resource.
     */
    public function show(Request $request, string $slug, CartManager $cartManager): Response
    {
        $product = Product::query()
            ->visible()
            ->with([
                'category.parent',
                'attributeValues.attribute',
                'colors.images',
                'colors.variants',
            ])
            ->where('products.slug', $slug)
            ->firstOrFail();

        $finalPrice = $product->discount_price ?? $product->base_price;
        $parent     = $product->category->parent;

        // Group attribute values by their group name, so two seasons would show as "Summer, Winter" on one line.
        $attributes = $product->attributeValues
            ->sortBy('attribute_id')
            ->groupBy(fn($value) => $value->attribute->name)
            ->map(fn($values, $name) => [
                'name'  => $name,
                'value' => $values->pluck('value')->join(', '),
            ])
            ->values();

        $order = array_flip(Sizes::ALL);

        // How many of each variant this visitor already has in their cart, as [variant_id => quantity].
        // pluck('quantity', 'product_variant_id') builds exactly that map. No cart yet means an empty list.
        $inCart = $cartManager->current()?->items()->pluck('quantity', 'product_variant_id') ?? collect();

        $colors = $product->colors->map(fn(ProductColor $color) => [
            'id'       => $color->id,
            'name'     => $color->name,
            'hex'      => $color->hex,
            'images'   => $color->images->map(fn(Image $image) => [
                'id'  => $image->id,
                'url' => Storage::disk('public')->url($image->path),
                'alt' => $image->alt,
            ])->values(),
            'variants' => $color->variants
                ->sortBy(fn(ProductVariant $variant) => $order[$variant->size] ?? 99)
                ->map(fn(ProductVariant $variant) => [
                    'id'    => $variant->id,
                    'size'  => $variant->size,
                    'stock' => $variant->stock,
                    'in_cart' => (int) ($inCart[$variant->id] ?? 0),   // 0 when this variant isn't in the cart
                    // A variant's own price replaces the product price; otherwise it follows the product.
                    'price' => (float) ($variant->price ?? $finalPrice),
                ])
                ->values(),
        ])->values();

        // "You may also like": products from the same parent category (Tops...), same category first.
        $siblingIds = $parent
            ? Category::where('parent_id', $parent->id)->pluck('id')
            : collect([$product->category_id]);

        $related = Product::query()
            ->visible()
            ->withRatings()
            ->with(['category:id,name', 'colors.images'])
            ->whereIn('category_id', $siblingIds)
            ->where('products.id', '!=', $product->id)
            ->orderByRaw('products.category_id = ? desc', [$product->category_id])
            ->orderByDesc('products.is_best_seller')
            ->orderByDesc('products.id')
            ->limit(4)
            ->get()
            ->map(fn(Product $related) => ProductPresenter::card($related)); // reuse the card format from the listing

        // The size guide follows the parent category: tops, bottoms or outerwear.
        $guide = $parent?->slug ?? $product->category->slug;

        // REVIEWS ------------------------------------------------------------------
        // "Show more" asks for ?reviews=10, 15...
        $limit = min(max((int) $request->query('reviews', 5), 5), 50);

        // How many reviews of each star count, in ONE query: [5 => 8, 4 => 3, 2 => 1]
        $counts = Review::query()
            ->where('product_id', $product->id)
            ->where('is_visible', true)
            ->selectRaw('rating, count(*) as total')
            ->groupBy('rating')
            ->pluck('total', 'rating');

        $reviewCount = (int) $counts->sum();

        // Always list 5 down to 1, with 0 for the stars nobody gave. mapWithKeys builds "star => count" pairs.
        $distribution = collect([5, 4, 3, 2, 1])->mapWithKeys(fn(int $star) => [$star => (int) ($counts[$star] ?? 0)]);

        // Average = (sum of stars x how many gave them) / number of reviews.
        $average = $reviewCount > 0
            ? round($counts->map(fn($total, $star) => $total * $star)->sum() / $reviewCount, 1)
            : 0;

        $reviewItems = Review::query()
            ->where('product_id', $product->id)
            ->where('is_visible', true)
            ->with('user:id,name')
            ->latest('id')
            ->limit($limit)
            ->get();

        $mine = $request->user()?->reviews()->where('product_id', $product->id)->first();

        return Inertia::render('products/Show', [
            'product' => [
                'id' => $product->id,
                'name' => $product->name,
                'slug' => $product->slug,
                'description' => $product->description,
                'category' => ['name' => $product->category->name, 'slug' => $product->category->slug],
                'parent_category' => $parent ? ['name' => $parent->name, 'slug' => $parent->slug] : null,
                'base_price' => (float) $product->base_price,
                'final_price' => (float) $finalPrice,
                'on_sale' => $product->discount_price !== null,
                'discount_percent' => $product->discount_price !== null
                    ? (int) round((1 - $product->discount_price / $product->base_price) * 100)
                    : null,
                'attributes' => $attributes,
                'colors' => $colors,
                'size_guide' => in_array($guide, ['tops', 'bottoms', 'outerwear'], true) ? $guide : 'tops',
            ],
            'related' => $related,
            'reviews' => [
                'summary' => ['average' => $average, 'count' => $reviewCount, 'distribution' => $distribution],
                'items' => $reviewItems->map(fn(Review $review) => ReviewPresenter::item($review))->values(),
                'shown' => $limit,
                'has_more' => $reviewCount > $limit,
            ],
            'my_review' => $mine ? ReviewPresenter::mine($mine) : null,
            'can_review' => $request->user()?->hasReceived($product) ?? false, // guests: false
            'max_per_order' => CartManager::MAX_PER_LINE,
        ]);
    }
}
