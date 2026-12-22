<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SaveCouponTierRequest;
use App\Models\CouponTier;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class CouponTierController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(): Response
    {
        return Inertia::render('admin/coupons/tiers/Index', [
            'tiers' => CouponTier::query()
                ->orderBy('min_subtotal')
                ->get()
                ->map(fn(CouponTier $tier) => [
                    'id' => $tier->id,
                    'min_subtotal' => (float) $tier->min_subtotal,
                    'percent' => $tier->percent,
                    'max_discount' => $tier->max_discount !== null ? (float) $tier->max_discount : null,
                ]),
            'valid_days' => (int) config('store.coupons.valid_days'),
        ]);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(SaveCouponTierRequest $request): RedirectResponse
    {
        CouponTier::create($request->validated());

        return back()->with('success', 'Tier added.');
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(SaveCouponTierRequest $request, CouponTier $tier): RedirectResponse
    {
        $tier->update($request->validated());

        return back()->with('success', 'Tier saved.');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(CouponTier $tier): RedirectResponse
    {
        // Only future rewards are affected: coupons already issued keep the numbers they were created with.
        $tier->delete();

        return back()->with('success', 'Tier deleted.');
    }
}
