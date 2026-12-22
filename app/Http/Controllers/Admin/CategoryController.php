<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\CategoryFilterRequest;
use App\Http\Requests\Admin\SaveCategoryRequest;
use App\Models\Category;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class CategoryController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(CategoryFilterRequest $request): Response
    {
        $filters = $request->validated();

        // PAGINATION: only the MAIN categories are paginated (6 per page). Each one brings ALL of its
        // sub-categories with it (the `children` below), so a main category is never cut in half
        // between two pages, however many sub-categories it has.
        $paginator = Category::query()
            ->whereNull('parent_id')
            ->withCount('products') // adds products_count
            // The sub-categories come with their own product count, in name order.
            ->with(['children' => fn($query) => $query->withCount('products')->orderBy('name')])
            // Search: a main category is found by its own name OR by the name of any of its sub-categories
            // (searching "jeans" finds "Men" because it holds "Jeans"). The wrapping function keeps the OR inside.
            ->when($filters['search'] ?? null, function ($query, $search) {
                $query->where(function ($q) use ($search) {
                    $q->where('name', 'like', "%{$search}%")
                        ->orWhereHas('children', fn($child) => $child->where('name', 'like', "%{$search}%"));
                });
            })
            ->orderBy('name')
            ->paginate(6)
            ->withQueryString(); // keeps ?search=... when going to page 2

        // The numbers on the top of the page, in ONE query over ALL categories (not just this page).
        // sum(condition) counts the rows where the condition is true.
        $totals = Category::query()
            ->selectRaw('count(*) as total, sum(parent_id is null) as main, sum(is_active = 0) as hidden')
            ->first();

        return Inertia::render('admin/categories/Index', [
            // A tree: every main category on this page with its sub-categories inside it.
            'categories' => $paginator->through(fn(Category $parent) => [
                ...$this->row($parent),
                'children' => $parent->children->map(fn(Category $child) => $this->row($child))->values(),
            ]),

            // The choices for "Parent category" in the form: ALL main categories, not only the ones on this page.
            'parents' => Category::query()
                ->whereNull('parent_id')
                ->orderBy('name')
                ->get(['id', 'name'])
                ->map(fn(Category $parent) => ['id' => $parent->id, 'name' => $parent->name])
                ->values(),

            'filters' => (object) $filters, // (object) so an empty array is sent as {} and not []
            'counts' => [
                'main' => (int) $totals->main,
                'sub' => (int) $totals->total - (int) $totals->main,
                'hidden' => (int) $totals->hidden,
            ],
        ]);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(SaveCategoryRequest $request): RedirectResponse
    {
        $data = $request->validated();

        $category = Category::create([
            'name' => $data['name'],
            'parent_id' => $data['parent_id'] ?? null,
            'is_active' => $data['is_active'],
            'slug' => $this->uniqueSlug($data['name']),
        ]);

        return back()->with('success', "{$category->name} was added.");
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(SaveCategoryRequest $request, Category $category): RedirectResponse
    {
        // The slug is NOT updated on purpose: it is in the store's web addresses (?category=shirts),
        // so renaming a category must not break links and filters people already have.
        $category->update($request->validated());

        return back()->with('success', 'Category saved.');
    }

    // The quick show/hide button.
    public function toggle(Category $category): RedirectResponse
    {
        $category->update(['is_active' => ! $category->is_active]);

        return back()->with('success', $category->is_active ? 'Category is visible again.' : 'Category hidden.');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Category $category): RedirectResponse
    {
        if ($category->children()->exists()) {
            throw ValidationException::withMessages([
                'category' => 'Delete or move its sub-categories first.',
            ]);
        }

        // withTrashed(): a product deleted into the "trash" still points at its category, so it counts too.
        if ($category->products()->withTrashed()->exists()) {
            throw ValidationException::withMessages([
                'category' => 'This category still has products. Move them to another category, or hide the category instead.',
            ]);
        }

        $category->delete();

        return back()->with('success', "{$category->name} was deleted.");
    }

    // The small array the page needs for one category.
    private function row(Category $category): array
    {
        return [
            'id' => $category->id,
            'name' => $category->name,
            'slug' => $category->slug,
            'parent_id' => $category->parent_id,
            'is_active' => $category->is_active,
            'products_count' => $category->products_count,
        ];
    }

    // "Men's Shirts" -> "mens-shirts". If that address is taken, "mens-shirts-2", "mens-shirts-3"...
    private function uniqueSlug(string $name): string
    {
        $base = Str::slug($name) ?: 'category'; // a name with no usable letters still gets a slug
        $slug = $base;
        $number = 2;

        while (Category::where('slug', $slug)->exists()) {
            $slug = "{$base}-{$number}";
            $number++;
        }

        return $slug;
    }
}
