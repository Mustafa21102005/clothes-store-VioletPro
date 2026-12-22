<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ProductFilterRequest;
use App\Http\Requests\Admin\SaveProductRequest;
use App\Http\Requests\Admin\UpdateProductFlagsRequest;
use App\Models\Attribute;
use App\Models\Category;
use App\Models\Product;
use App\Support\Sizes;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class ProductController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(ProductFilterRequest $request): Response
    {
        $filters = $request->validated();

        $paginator = Product::query()
            ->with(['category:id,name', 'colors.images'])
            ->withCount('colors') // adds colors_count
            ->withSum('variants as stock_total', 'stock') // adds stock_total: the stock of ALL sizes and colors together
            ->when($filters['search'] ?? null, fn($query, $search) => $query->where('products.name', 'like', "%{$search}%"))
            ->when($filters['category'] ?? null, function ($query, $slug) {
                // A parent category includes its children, like in the store.
                $category = Category::where('slug', $slug)->first();
                $ids = $category->children()->pluck('id')->push($category->id);

                $query->whereIn('products.category_id', $ids);
            })
            ->when($filters['status'] ?? null, fn($query, $status) => match ($status) {
                'best_sellers' => $query->where('products.is_best_seller', true),
                'hidden' => $query->where('products.is_active', false),
                'on_sale' => $query->whereNotNull('products.discount_price'),
            })
            ->orderByDesc('products.id')
            ->paginate(15)
            ->withQueryString(); // page links keep the filters

        $visibleIds = Product::visible()->whereIn('products.id', collect($paginator->items())->pluck('id'))
            ->pluck('products.id');

        $products = $paginator->through(function (Product $product) use ($visibleIds) {
            $image = $product->colors->first()?->images->first();

            return [
                'id' => $product->id,
                'name' => $product->name,
                'slug' => $product->slug,
                'category' => $product->category?->name,
                'image' => $image ? Storage::disk('public')->url($image->path) : null,
                // Does ANY color of the product have a photo? (colors.images is already loaded above, so this costs no query.)
                // The best-seller switch uses it to warn the admin that a photo is needed first.
                'has_images' => $product->colors->contains(fn($color) => $color->images->isNotEmpty()),
                'base_price' => (float) $product->base_price,
                'discount_price' => $product->discount_price !== null ? (float) $product->discount_price : null,
                'stock_total' => (int) $product->stock_total,
                'colors_count' => $product->colors_count,
                'is_best_seller' => $product->is_best_seller,
                'is_active' => $product->is_active,
                'hidden_by_season' => $product->is_active && ! $visibleIds->contains($product->id),
            ];
        });

        $categories = $this->categoryOptions();

        return Inertia::render('admin/products/Index', [
            'products' => $products,
            'filters' => (object) $filters, // an object even when empty ({} instead of [])
            'categories' => $categories,
        ]);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create(): Response
    {
        return Inertia::render('admin/products/Create', $this->formOptions());
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(SaveProductRequest $request): RedirectResponse
    {
        $data = $request->validated();

        // A transaction: the product and its attribute links are saved together, or not at all.
        $product = DB::transaction(function () use ($data) {
            $product = Product::create([
                // Arr::except drops the keys that are not columns of the products table.
                ...Arr::except($data, ['attribute_values', 'is_active', 'is_best_seller']),
                'is_active' => false, // a brand new product has no colors yet, so it always starts hidden
                'is_best_seller' => false, // ...and no photos yet, so it can't be a best seller yet either
            ]);

            // sync() makes the pivot table hold EXACTLY this list of ids.
            $product->attributeValues()->sync($data['attribute_values'] ?? []);

            return $product;
        });

        // If the admin ticked "best seller" on the form, say why it was not applied (instead of ignoring it silently).
        $message = $request->boolean('is_best_seller')
            ? 'Product created. Add its colors and photos, then you can mark it as a best seller.'
            : 'Product created. Colors, photos and sizes come next.';

        return redirect()->route('admin.products.edit', $product)->with('success', $message);
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Product $product): Response
    {
        $product->load(['attributeValues:id', 'colors.images', 'colors.variants']);

        return Inertia::render('admin/products/Edit', [
            ...$this->formOptions(),
            'product' => [
                'id' => $product->id,
                'name' => $product->name,
                'slug' => $product->slug,
                'category_id' => $product->category_id,
                'description' => $product->description,
                'base_price' => (float) $product->base_price,
                'discount_price' => $product->discount_price !== null ? (float) $product->discount_price : null,
                'is_best_seller' => $product->is_best_seller,
                'is_active' => $product->is_active,
                'attribute_values' => $product->attributeValues->pluck('id')->values(), // just the ids of the checked boxes
            ],
            'has_variants' => $product->colors->flatMap->variants->isNotEmpty(), // does ANY color have a size?
            'size_options' => [
                'tops' => Sizes::TOPS,
                'bottoms' => Sizes::BOTTOMS,
                'standard_tops' => Sizes::STANDARD_TOPS,
                'standard_bottoms' => Sizes::STANDARD_BOTTOMS,
            ],
            'colors' => $product->colors->map(fn($color) => [
                'id' => $color->id,
                'name' => $color->name,
                'hex' => $color->hex,
                'images' => $color->images->map(fn($image) => [
                    'id' => $image->id,
                    'url' => Storage::disk('public')->url($image->path),
                    'is_primary' => $image->is_primary,
                ])->values(),
                'variants' => $color->variants
                    ->sortBy(fn($variant) => array_search($variant->size, Sizes::ALL))
                    ->map(fn($variant) => [
                        'id' => $variant->id,
                        'size' => $variant->size,
                        'stock' => $variant->stock,
                        'price' => $variant->price !== null ? (float) $variant->price : null,
                    ])
                    ->values(),
            ])->values(),
        ]);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(SaveProductRequest $request, Product $product): RedirectResponse
    {
        $data = $request->validated();

        // Saving the form with "best seller" ticked is only allowed when the product has a photo.
        if ($request->boolean('is_best_seller')) {
            $this->ensureHasImages($product);
        }

        DB::transaction(function () use ($product, $data) {
            $product->update(Arr::except($data, ['attribute_values']));
            $product->attributeValues()->sync($data['attribute_values'] ?? []);
        });

        return back()->with('success', 'Product saved.');
    }

    /**
     * One small endpoint for the two switches in the list.
     */
    public function updateFlags(UpdateProductFlagsRequest $request, Product $product): RedirectResponse
    {
        // Turning "best seller" ON needs a photo. (Turning it off, or the "visible" switch, never does.)
        if ($request->has('is_best_seller') && $request->boolean('is_best_seller')) {
            $this->ensureHasImages($product);
        }

        $product->update($request->validated());

        return back();
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Product $product): RedirectResponse
    {
        $product->delete();

        return redirect()->route('admin.products.index')->with('success', "{$product->name} was deleted.");
    }

    // The rule "a best seller needs at least one photo", in ONE place. The list's switch and the edit form both use it.
    // Photos belong to the product's colors, so we look for any color of this product that has an image.
    // The error is under the key "is_best_seller", so each screen can show it where it belongs.
    private function ensureHasImages(Product $product): void
    {
        if (! $product->colors()->whereHas('images')->exists()) {
            throw ValidationException::withMessages([
                'is_best_seller' => 'Add at least one photo to this product before making it a best seller.',
            ]);
        }
    }

    // The options both forms need: the category dropdown and the attribute groups with ALL their values.
    private function formOptions(): array
    {
        return [
            'categories' => $this->categoryOptions(),
            'attributes' => Attribute::query()
                ->with(['values' => fn($query) => $query->orderBy('id')])
                ->orderBy('id')
                ->get()
                ->map(fn(Attribute $attribute) => [
                    'id' => $attribute->id,
                    'name' => $attribute->name,
                    'slug' => $attribute->slug,
                    // Hidden seasons are included on purpose, so you can tag products for a season that is switched off.
                    'values' => $attribute->values->map(fn($value) => [
                        'id' => $value->id,
                        'value' => $value->value,
                        'is_active' => $value->is_active,
                    ])->values(),
                ])
                ->values(),
        ];
    }

    // A flat list for category dropdowns: each parent followed by its children (with a dash).
    private function categoryOptions(): Collection
    {
        return Category::query()
            ->whereNull('parent_id')
            ->with('children')
            ->orderBy('name')
            ->get()
            ->flatMap(fn(Category $parent) => $parent->children
                ->sortBy('name')
                ->map(fn(Category $child) => ['id' => $child->id, 'slug' => $child->slug, 'label' => '— ' . $child->name])
                ->prepend(['id' => $parent->id, 'slug' => $parent->slug, 'label' => $parent->name]))
            ->values();
    }
}
