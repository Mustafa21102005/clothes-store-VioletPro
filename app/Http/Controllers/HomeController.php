<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Coupon;
use App\Models\CouponTier;
use App\Models\Product;
use App\Models\SiteSetting;
use App\Models\Testimonial;
use App\Support\ProductPresenter;
use Illuminate\Database\Eloquent\Builder;
use Inertia\Inertia;
use Inertia\Response;

class HomeController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(): Response
    {
        // The hero shows three products: best-sellers first, then the newest to fill any gaps.
        $hero = $this->products()
            ->orderByDesc('products.is_best_seller')
            ->orderByDesc('products.id')
            ->limit(3)
            ->get();

        // BEST-SELLERS: exactly the products the admin ticked, newest first.
        $bestSellers = $this->products()
            ->where('products.is_best_seller', true)
            ->orderByDesc('products.id')
            ->limit(8)
            ->get();

        // ON SALE: a product is on offer when discount_price is filled in. The biggest percentage discount comes first.
        $onSale = $this->products()
            ->whereNotNull('products.discount_price')
            ->orderByRaw('(products.base_price - products.discount_price) / products.base_price desc')
            ->limit(4)
            ->get();

        // CATEGORY SECTIONS: for each top-level category, four products from it or any of its children.
        $sections = Category::query()
            ->whereNull('parent_id')
            ->where('is_active', true)
            ->with(['children' => fn($query) => $query->where('is_active', true)])
            ->orderBy('name')
            ->get()
            ->map(function (Category $parent) {
                // The ids of the children plus the parent's own id (push adds one item to the collection).
                $ids = $parent->children->pluck('id')->push($parent->id);

                $products = $this->products()
                    ->whereIn('products.category_id', $ids)
                    ->orderByDesc('products.is_best_seller')
                    ->orderByDesc('products.id')
                    ->limit(4)
                    ->get();

                return [
                    'name' => $parent->name,
                    'slug' => $parent->slug,
                    'products' => $products->map(fn(Product $p) => ProductPresenter::card($p))->values(),
                ];
            })
            ->filter(fn(array $section) => $section['products']->isNotEmpty()) // skip a category with nothing to show
            ->values();

        // TESTIMONIALS: every one the admin has not hidden, with 4 or 5 stars and some text (the section scrolls them in a loop).
        $testimonials = Testimonial::query()
            ->where('is_active', true)
            ->where('rating', '>=', 4)
            ->where('quote', '!=', '')
            // "order_id is null" is 1 for a sample and 0 for a real customer's testimonial, so ordering by it
            // puts the REAL ones first. The samples only fill the places that are left.
            ->orderByRaw('order_id is null')
            ->latest('id') // newest first inside each group
            // The homepage row shows them ALL, up to a safe cap (so one day with hundreds of testimonials can't make the page heavy).
            ->limit(30)
            ->get()
            ->map(fn(Testimonial $t) => $t->only(['id', 'name', 'location', 'rating', 'quote']));

        return Inertia::render('home/Index', [
            'hero' => $hero->map(fn(Product $p) => ProductPresenter::card($p))->values(),
            'best_sellers' => $bestSellers->map(fn(Product $p) => ProductPresenter::card($p))->values(),
            'on_sale' => $onSale->map(fn(Product $p) => ProductPresenter::card($p))->values(),
            'category_sections' => $sections,
            'rewards' => [
                'tiers' => CouponTier::orderBy('min_subtotal')->get()->map(fn(CouponTier $tier) => [
                    'min' => (float) $tier->min_subtotal,
                    'percent' => $tier->percent,
                ])->values(),
                'valid_days' => (int) config('store.coupons.valid_days'),
            ],
            'free_shipping_over' => (float) config('store.shipping.free_over'),
            'testimonials' => $testimonials,
            'promo' => $this->featuredPromo(),
            'history' => SiteSetting::forStore()['history'],
        ]);
    }

    // The starting point of every product query here: only products the store may show right now (active, and not hidden by the season rule), with what the cards need loaded in advance.
    private function products(): Builder
    {
        return Product::query()->visible()->withRatings()->with(['category:id,name', 'colors.images']);
    }

    // The promo shown in the banner at the top of the home page, or null when there is nothing to show.
    private function featuredPromo(): ?array
    {
        $coupon = Coupon::query()
            ->where('source', 'promo')
            ->where('is_featured', true)
            ->latest('id')
            ->first();

        // Nothing featured, or it has ended or is used up since: no banner (never advertise a code that fails at checkout).
        if (! $coupon || ! $coupon->isLive()) {
            return null;
        }

        return [
            'code' => $coupon->code,
            'percent' => $coupon->percent,
            // The admin's wording, or a default headline.
            'title' => $coupon->banner_title ?: "{$coupon->percent}% off your order",
            'text' => $coupon->banner_text, // null = the banner writes its own sentence
            'max_discount' => $coupon->max_discount !== null ? (float) $coupon->max_discount : null,
            'min_subtotal' => (float) $coupon->min_subtotal,
            'expires_at' => $coupon->expires_at?->toIso8601String(),
            // How many uses are left, or null when the code has no limit.
            'uses_left' => $coupon->max_uses !== null ? max(0, $coupon->max_uses - $coupon->times_used) : null,
            'once_per_customer' => $coupon->once_per_customer,
        ];
    }
}
