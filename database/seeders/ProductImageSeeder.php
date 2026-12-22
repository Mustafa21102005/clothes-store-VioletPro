<?php

namespace Database\Seeders;

use App\Models\ProductColor;
use App\Support\GarmentSvg;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class ProductImageSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $disk = Storage::disk('public');

        // Load every color together with what the drawings need: its product, the product's category, and the product's attribute values (to find the fabric).
        $colors = ProductColor::with(['product.category', 'product.attributeValues.attribute'])->get();

        foreach ($colors as $color) {
            $product = $color->product;

            // Find this product's Fabric value (Cotton, Denim...). first(fn) returns the first match, or null.
            $fabric = $product->attributeValues->first(fn($value) => $value->attribute->slug === 'fabric');

            $label = "{$product->name} · {$color->name}"; // the caption printed under each picture

            // The three pictures of this color.
            $views = [
                'front' => GarmentSvg::front($product->category->slug, $color->hex, $label),
                'back' => GarmentSvg::back($product->category->slug, $color->hex, $label),
                'fabric' => GarmentSvg::fabric($fabric?->slug ?? 'cotton', $color->hex, ($fabric?->value ?? 'Cotton') . " · {$color->name}"),
            ];

            foreach ($views as $view => $svg) {
                $path = "products/{$product->slug}/" . Str::slug($color->name) . "-{$view}.svg";

                $disk->put($path, $svg);

                $color->images()->updateOrCreate(
                    ['path' => $path],
                    [
                        'alt'        => "{$product->name} in {$color->name}, {$view} view",
                        'is_primary' => $view === 'front',
                    ],
                );
            }
        }
    }
}
