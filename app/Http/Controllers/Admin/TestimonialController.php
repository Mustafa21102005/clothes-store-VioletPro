<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ReviewFilterRequest;
use App\Models\Testimonial;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class TestimonialController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(ReviewFilterRequest $request): Response
    {
        $filters = $request->validated(); // status (visible|hidden), rating (1-5), search

        $paginator = Testimonial::query()
            ->with('user:id,name,email')
            // is_active is the "visible" column: visible = true, hidden = false.
            ->when($filters['status'] ?? null, fn($query, $status) => $query->where('is_active', $status === 'visible'))
            ->when($filters['rating'] ?? null, fn($query, $rating) => $query->where('rating', $rating))
            ->when($filters['search'] ?? null, function ($query, $search) {
                // Wrapped in parentheses so the ORs can't escape and break the other filters.
                $query->where(function ($q) use ($search) {
                    $q->where('quote', 'like', "%{$search}%")
                        ->orWhere('name', 'like', "%{$search}%")
                        ->orWhereHas('user', fn($user) => $user
                            ->where('name', 'like', "%{$search}%")
                            ->orWhere('email', 'like', "%{$search}%"));
                });
            })
            ->latest('id')
            ->paginate(10)
            ->withQueryString();

        $testimonials = $paginator->through(fn(Testimonial $testimonial) => [
            'id' => $testimonial->id,
            'name' => $testimonial->name,
            'customer' => $testimonial->user
                ? ['name' => $testimonial->user->name, 'email' => $testimonial->user->email]
                : null,
            'order_id' => $testimonial->order_id,
            'rating' => $testimonial->rating,
            'quote' => $testimonial->quote,
            'is_active' => $testimonial->is_active,
            // The homepage rule for real testimonials: visible, 4+ stars and some text.
            'on_homepage' => $testimonial->is_active
                && $testimonial->rating >= 4
                && filled($testimonial->quote),
            'created_at' => $testimonial->created_at->toIso8601String(),
        ]);

        // The numbers on the status pills, in ONE query. sum(condition) counts the rows where it is true.
        $totals = Testimonial::query()
            ->selectRaw('count(*) as total, sum(is_active = 1) as visible')
            ->first();

        $visible = (int) $totals->visible; // sum() gives null on an empty table; (int) turns that into 0

        return Inertia::render('admin/testimonials/Index', [
            'testimonials' => $testimonials,
            'filters' => (object) $filters,
            'counts' => [
                'all' => (int) $totals->total,
                'visible' => $visible,
                'hidden' => (int) $totals->total - $visible,
            ],
        ]);
    }

    // Flips is_active.
    public function toggle(Testimonial $testimonial): RedirectResponse
    {
        $testimonial->update(['is_active' => ! $testimonial->is_active]);

        return back()->with(
            'success',
            $testimonial->is_active ? 'The testimonial is visible again.' : 'The testimonial is now hidden.'
        );
    }
}
