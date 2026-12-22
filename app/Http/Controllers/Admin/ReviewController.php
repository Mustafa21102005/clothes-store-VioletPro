<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ReviewFilterRequest;
use App\Models\Review;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class ReviewController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(ReviewFilterRequest $request): Response
    {
        $filters = $request->validated();

        $paginator = Review::query()
            ->with([
                'user:id,name,email',
                // withTrashed(): the product may have been soft-deleted, and the review should still show its name.
                'product' => fn($query) => $query->withTrashed()->select('id', 'name', 'slug'),
            ])
            // is_visible is a boolean column, so "visible" means true and "hidden" means false.
            ->when($filters['status'] ?? null, fn($query, $status) => $query->where('is_visible', $status === 'visible'))
            ->when($filters['rating'] ?? null, fn($query, $rating) => $query->where('rating', $rating))
            ->when($filters['search'] ?? null, function ($query, $search) {
                // Wrapped in parentheses so the ORs can't escape and break the other filters.
                $query->where(function ($q) use ($search) {
                    $q->where('title', 'like', "%{$search}%")
                        ->orWhere('body', 'like', "%{$search}%")
                        ->orWhereHas('user', fn($user) => $user
                            ->where('name', 'like', "%{$search}%")
                            ->orWhere('email', 'like', "%{$search}%"))
                        ->orWhereHas('product', fn($product) => $product
                            ->withTrashed()
                            ->where('name', 'like', "%{$search}%"));
                });
            })
            ->latest('id')
            ->paginate(10)
            ->withQueryString(); // keeps ?status=...&search=... when going to page 2

        // Turn each model into a small array: the page only receives what it shows (never the whole model).
        $reviews = $paginator->through(fn(Review $review) => [
            'id' => $review->id,
            'rating' => $review->rating,
            'title' => $review->title,
            'body' => $review->body,
            'is_visible' => $review->is_visible,
            'created_at' => $review->created_at->toIso8601String(),
            'customer' => $review->user ? ['name' => $review->user->name, 'email' => $review->user->email] : null,
            'product' => $review->product ? ['name' => $review->product->name] : null,
        ]);

        // The numbers on the status pills, in ONE query. sum(condition) counts the rows where it is true.
        $totals = Review::query()
            ->selectRaw('count(*) as total, sum(is_visible = 1) as visible')
            ->first();

        $visible = (int) $totals->visible; // sum() gives null on an empty table; (int) turns that into 0

        return Inertia::render('admin/reviews/Index', [
            'reviews' => $reviews,
            'filters' => (object) $filters, // (object) so an empty array is sent as {} and not []
            'counts' => [
                'all' => (int) $totals->total,
                'visible' => $visible,
                'hidden' => (int) $totals->total - $visible,
            ],
        ]);
    }

    // Flips is_visible.
    public function toggle(Review $review): RedirectResponse
    {
        $review->update(['is_visible' => ! $review->is_visible]);

        return back()->with(
            'success',
            $review->is_visible ? 'The review is visible in the store again.' : 'The review is now hidden from the store.'
        );
    }
}
