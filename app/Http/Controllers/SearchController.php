<?php

namespace App\Http\Controllers;

use App\Http\Requests\SearchRequest;
use App\Models\Category;
use App\Models\Product;
use App\Support\ProductPresenter;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Inertia\Inertia;
use Inertia\Response;

class SearchController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(SearchRequest $request): Response
    {
        $term = trim((string) $request->validated('q'));
        $isAdmin = $request->user()?->is_admin === true;

        $paginator = $this->buildSearchQuery($term, $isAdmin)
            ->paginate(12)
            ->withQueryString();

        $visibleIds = Product::visible()
            ->whereIn('products.id', collect($paginator->items())->pluck('id'))
            ->pluck('products.id');

        $products = $paginator->through(
            fn(Product $product) => $this->presentSearchResult($product, $visibleIds)
        );

        return Inertia::render('search/Index', [
            'products' => $products,
            'query' => $term,
            'is_admin' => $isAdmin,
        ]);
    }

    /**
     * Lightweight JSON endpoint for the real-time search modal.
     */
    public function suggest(SearchRequest $request): JsonResponse
    {
        $term = trim((string) $request->validated('q'));
        $isAdmin = $request->user()?->is_admin === true;

        if ($term === '') {
            return response()->json([
                'products' => [],
                'categories' => [],
                'total' => 0,
            ]);
        }

        $baseQuery = $this->buildSearchQuery($term, $isAdmin);
        $total = (clone $baseQuery)->toBase()->getCountForPagination();
        $items = $baseQuery->limit(6)->get();

        $visibleIds = Product::visible()
            ->whereIn('products.id', $items->pluck('id'))
            ->pluck('products.id');

        $like = '%' . addcslashes($term, '%_\\') . '%';
        $categories = Category::query()
            ->where('name', 'like', $like)
            ->limit(3)
            ->get(['id', 'name', 'slug']);

        return response()->json([
            'products' => $items->map(
                fn(Product $product) => $this->presentSearchResult($product, $visibleIds)
            )->values(),
            'categories' => $categories,
            'total' => $total,
        ]);
    }

    private function buildSearchQuery(string $term, bool $isAdmin): Builder
    {
        return Product::query()
            ->with(['category:id,name', 'colors.images'])
            ->withRatings()
            ->withSum('variants as stock_total', 'stock')
            ->when(! $isAdmin, fn($query) => $query->where('products.is_active', true))
            ->when($term !== '', function ($query) use ($term) {
                $like = '%' . addcslashes($term, '%_\\') . '%';

                $query->where(function ($q) use ($like) {
                    $q->where('products.name', 'like', $like)
                        ->orWhere('products.description', 'like', $like)
                        ->orWhereHas('category', fn($category) => $category->where('name', 'like', $like))
                        ->orWhereHas('attributeValues', fn($value) => $value->where('value', 'like', $like));
                });
            })
            ->orderByDesc('products.is_active')
            ->orderByRaw('(coalesce(stock_total, 0) > 0) desc')
            ->when($term !== '', fn($query) => $query->orderByRaw('products.name like ? desc', [addcslashes($term, '%_\\') . '%']))
            ->orderByDesc('products.id');
    }

    private function presentSearchResult(Product $product, $visibleIds): array
    {
        $availability = match (true) {
            ! $product->is_active => 'hidden',
            ! $visibleIds->contains($product->id) => 'out_of_season',
            (int) $product->stock_total <= 0 => 'out_of_stock',
            default => 'available',
        };

        return [
            ...ProductPresenter::card($product),
            'availability' => $availability,
            'url' => match ($availability) {
                'available', 'out_of_stock' => route('products.show', $product->slug, absolute: false),
                'hidden' => route('admin.products.edit', $product, absolute: false),
                default => null,
            },
        ];
    }
}
