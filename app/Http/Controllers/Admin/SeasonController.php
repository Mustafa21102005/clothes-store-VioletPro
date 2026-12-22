<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ApplySeasonPresetRequest;
use App\Models\Attribute;
use App\Models\AttributeValue;
use App\Models\Product;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class SeasonController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(): Response
    {
        $season = Attribute::where('slug', 'season')->firstOrFail();

        return Inertia::render('admin/seasons/Index', [
            'seasons' => $season->values()
                ->withCount('products') // how many products carry each season
                ->orderBy('id')
                ->get()
                ->map(fn(AttributeValue $value) => [
                    'id' => $value->id,
                    'name' => $value->value,
                    'slug' => $value->slug,
                    'is_active' => $value->is_active,
                    'products_count' => $value->products_count,
                ]),
            'stats' => [
                'active_products' => Product::where('is_active', true)->count(),
                'visible_products' => Product::visible()->count(), // after the season rule
            ],
        ]);
    }

    /**
     * Switch a season on or off.
     */
    public function update(Request $request, AttributeValue $attributeValue): RedirectResponse
    {
        // This endpoint is only for seasons, never for fabrics or fits.
        abort_unless($attributeValue->attribute->slug === 'season', 404);

        $data = $request->validate(['is_active' => ['required', 'boolean']]);

        $attributeValue->update($data);

        return back();
    }

    /**
     * A preset: "switch ON exactly these seasons and OFF all the others", in one step.
     */
    public function preset(ApplySeasonPresetRequest $request): RedirectResponse
    {
        $season = Attribute::where('slug', 'season')->firstOrFail();
        $active = $request->validated('active');

        DB::transaction(function () use ($season, $active) {
            foreach ($season->values as $value) {
                $value->update(['is_active' => in_array($value->slug, $active, true)]);
            }
        });

        return back();
    }
}
