<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SaveAttributeValueRequest;
use App\Models\AttributeValue;
use App\Models\Attribute;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class AttributeValueController extends Controller
{
    private const SEASON = 'season'; // the slug of the Season group

    /**
     * Display a listing of the resource.
     */
    public function index(): Response
    {
        $groups = Attribute::query()
            ->where('slug', '!=', self::SEASON)
            // Each value comes with how many products use it (products_count).
            ->with(['values' => fn($query) => $query->withCount('products')->orderBy('id')])
            ->orderBy('id')
            ->get()
            ->map(fn(Attribute $attribute) => [
                'id' => $attribute->id,
                'name' => $attribute->name,
                'slug' => $attribute->slug,
                'values' => $attribute->values->map(fn(AttributeValue $value) => [
                    'id' => $value->id,
                    'value' => $value->value,
                    'is_active' => $value->is_active,
                    'products_count' => $value->products_count,
                ])->values(),
            ])
            ->values();

        return Inertia::render('admin/attributes/Index', ['groups' => $groups]);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(SaveAttributeValueRequest $request, Attribute $attribute): RedirectResponse
    {
        abort_if($attribute->slug === self::SEASON, 404); // seasons have their own page

        $value = $attribute->values()->create([
            'value' => $request->validated('value'),
            'slug' => $this->uniqueSlug($request->validated('value')),
            'is_active' => true,
        ]);

        return back()->with('success', "{$value->value} was added to {$attribute->name}.");
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(SaveAttributeValueRequest $request, AttributeValue $attributeValue): RedirectResponse
    {
        $this->refuseSeason($attributeValue);

        $attributeValue->update(['value' => $request->validated('value')]);

        return back()->with('success', 'Saved.');
    }

    // Hide or show a value. A hidden value stays on the products that already have it.
    public function toggle(AttributeValue $attributeValue): RedirectResponse
    {
        $this->refuseSeason($attributeValue);

        $attributeValue->update(['is_active' => ! $attributeValue->is_active]);

        return back()->with('success', $attributeValue->is_active ? 'Value is visible again.' : 'Value hidden.');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(AttributeValue $attributeValue): RedirectResponse
    {
        $this->refuseSeason($attributeValue);

        // withTrashed(): a product in the "trash" still has its values, so it counts too.
        if ($attributeValue->products()->withTrashed()->exists()) {
            throw ValidationException::withMessages([
                'value' => "Products still use \"{$attributeValue->value}\". Hide it instead, or remove it from those products first.",
            ]);
        }

        $attributeValue->delete();

        return back()->with('success', "{$attributeValue->value} was deleted.");
    }

    // Season values are not edited here a wrong URL gets a 404.
    private function refuseSeason(AttributeValue $value): void
    {
        abort_if($value->attribute->slug === self::SEASON, 404);
    }

    // "Slim Fit" -> "slim-fit". If taken: "slim-fit-2"... Checked across ALL values, so it is safe
    // whether your table's unique index is on the slug alone or on (attribute_id, slug).
    private function uniqueSlug(string $text): string
    {
        $base = Str::slug($text) ?: 'value';
        $slug = $base;
        $number = 2;

        while (AttributeValue::where('slug', $slug)->exists()) {
            $slug = "{$base}-{$number}";
            $number++;
        }

        return $slug;
    }
}
