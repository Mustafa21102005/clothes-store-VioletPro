<?php

namespace Database\Seeders;

use App\Models\AttributeValue;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class CatalogSeeder extends Seeder
{
    private const COLORS = [
        'White' => '#f5f5f5',
        'Black' => '#111111',
        'Navy' => '#1f2a44',
        'Grey' => '#8a8d91',
        'Charcoal' => '#36393f',
        'Beige' => '#d8c7a8',
        'Khaki' => '#b5a27a',
        'Olive' => '#5b6236',
        'Burgundy' => '#6d1f2f',
        'Sky Blue' => '#7fb2e5',
        'Indigo' => '#2c3e66',
        'Brown' => '#6b4a32',
    ];

    private const TOP_SIZES = ['S', 'M', 'L', 'XL', 'XXL'];

    private const BOTTOM_SIZES = ['30', '32', '34', '36'];

    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $this->seedCategories();
        $this->seedProducts();
    }

    private function seedCategories(): void
    {
        $tree = [
            'Tops' => ['T-shirts', 'Polos', 'Shirts', 'Hoodies'],
            'Bottoms' => ['Jeans', 'Chinos', 'Pants', 'Shorts'],
            'Outerwear' => ['Jackets', 'Coats'],
        ];

        foreach ($tree as $parentName => $children) {
            $parent = Category::updateOrCreate(
                ['slug' => Str::slug($parentName)],
                ['name' => $parentName],
            );

            foreach ($children as $childName) {
                Category::updateOrCreate(
                    ['slug' => Str::slug($childName)],
                    ['name' => $childName, 'parent_id' => $parent->id], // parent_id links it under its parent
                );
            }
        }
    }

    private function seedProducts(): void
    {
        // Load every attribute value ONCE and build a lookup like "fabric:cotton" => 3.
        // mapWithKeys turns each value into one "key => id" pair.
        // This avoids running a database query for every single product.
        $valueIds = AttributeValue::with('attribute')->get()->mapWithKeys(
            fn($v) => [$v->attribute->slug . ':' . $v->slug => $v->id]
        );

        // One product per line, in this order:
        // [category slug, name, price, discount price, best seller?, colors, fabric, fit, season, occasion, size type]
        $products = [
            [
                't-shirts',
                'Essential Crew Tee',
                25,
                null,
                true,
                ['White', 'Black', 'Navy', 'Grey'],
                'Cotton',
                'Regular',
                'All Season',
                'Casual',
                'top'
            ],
            [
                't-shirts',
                'Oversized Graphic Tee',
                35,
                29,
                false,
                ['Black', 'Beige'],
                'Cotton',
                'Oversized',
                'Summer',
                'Casual',
                'top'
            ],
            [
                't-shirts',
                'Performance Training Tee',
                30,
                null,
                false,
                ['Charcoal', 'Sky Blue'],
                'Polyester',
                'Slim',
                'Summer',
                'Sport',
                'top'
            ],
            [
                'polos',
                'Classic Pique Polo',
                40,
                null,
                true,
                ['Navy', 'White', 'Burgundy'],
                'Cotton',
                'Regular',
                'Summer',
                'Casual',
                'top'
            ],
            [
                'polos',
                'Slim Knit Polo',
                48,
                39,
                false,
                ['Black', 'Olive'],
                'Cotton',
                'Slim',
                'All Season',
                'Casual',
                'top'
            ],
            [
                'shirts',
                'Oxford Button-Down Shirt',
                55,
                null,
                true,
                ['White', 'Sky Blue'],
                'Cotton',
                'Regular',
                'All Season',
                'Formal',
                'top'
            ],
            [
                'shirts',
                'Linen Summer Shirt',
                52,
                42,
                false,
                ['Beige', 'White', 'Olive'],
                'Linen',
                'Relaxed',
                'Summer',
                'Casual',
                'top'
            ],
            [
                'shirts',
                'Slim Dress Shirt',
                60,
                null,
                false,
                ['White', 'Navy'],
                'Cotton',
                'Slim',
                'All Season',
                'Formal',
                'top'
            ],
            [
                'hoodies',
                'Heavyweight Hoodie',
                65,
                null,
                true,
                ['Black', 'Grey', 'Burgundy'],
                'Cotton',
                'Oversized',
                'Winter',
                'Casual',
                'top'
            ],
            [
                'hoodies',
                'Zip Sport Hoodie',
                70,
                55,
                false,
                ['Charcoal', 'Navy'],
                'Polyester',
                'Regular',
                'Winter',
                'Sport',
                'top'
            ],
            [
                'jeans',
                'Slim Fit Jeans',
                75,
                null,
                true,
                ['Indigo', 'Black'],
                'Denim',
                'Slim',
                'All Season',
                'Casual',
                'bottom'
            ],
            [
                'jeans',
                'Relaxed Straight Jeans',
                80,
                64,
                false,
                ['Indigo', 'Grey'],
                'Denim',
                'Relaxed',
                'All Season',
                'Casual',
                'bottom'
            ],
            [
                'chinos',
                'Stretch Slim Chinos',
                70,
                null,
                true,
                ['Khaki', 'Navy', 'Olive'],
                'Cotton',
                'Slim',
                'All Season',
                'Casual',
                'bottom'
            ],
            [
                'chinos',
                'Tailored Chinos',
                78,
                null,
                false,
                ['Beige', 'Charcoal'],
                'Cotton',
                'Regular',
                'All Season',
                'Formal',
                'bottom'
            ],
            [
                'pants',
                'Wool Dress Trousers',
                110,
                95,
                false,
                ['Charcoal', 'Navy'],
                'Wool',
                'Regular',
                'Winter',
                'Formal',
                'bottom'
            ],
            [
                'pants',
                'Jogger Pants',
                45,
                null,
                false,
                ['Black', 'Grey'],
                'Polyester',
                'Relaxed',
                'All Season',
                'Sport',
                'bottom'
            ],
            [
                'shorts',
                'Linen Shorts',
                38,
                null,
                false,
                ['Beige', 'Navy'],
                'Linen',
                'Regular',
                'Summer',
                'Casual',
                'bottom'
            ],
            [
                'shorts',
                'Training Shorts',
                28,
                22,
                false,
                ['Black', 'Charcoal'],
                'Polyester',
                'Regular',
                'Summer',
                'Sport',
                'bottom'
            ],
            [
                'jackets',
                'Denim Trucker Jacket',
                120,
                null,
                true,
                ['Indigo', 'Black'],
                'Denim',
                'Regular',
                'All Season',
                'Casual',
                'top'
            ],
            [
                'jackets',
                'Leather Biker Jacket',
                220,
                185,
                false,
                ['Black', 'Brown'],
                'Leather',
                'Slim',
                'Winter',
                'Casual',
                'top'
            ],
            [
                'jackets',
                'Bomber Jacket',
                95,
                null,
                false,
                ['Olive', 'Black'],
                'Polyester',
                'Regular',
                'Winter',
                'Casual',
                'top'
            ],
            [
                'coats',
                'Wool Overcoat',
                240,
                null,
                false,
                ['Charcoal', 'Navy'],
                'Wool',
                'Regular',
                'Winter',
                'Formal',
                'top'
            ],
            [
                'coats',
                'Padded Puffer Coat',
                150,
                120,
                true,
                ['Black', 'Olive'],
                'Polyester',
                'Oversized',
                'Winter',
                'Casual',
                'top'
            ],
        ];

        // This foreach unpacks each row into named variables, in the same order as the columns above.
        foreach (
            $products as [
                $category,
                $name,
                $price,
                $discount,
                $best,
                $colors,
                $fabric,
                $fit,
                $season,
                $occasion,
                $sizeType
            ]
        ) {
            $product = Product::updateOrCreate(
                ['slug' => Str::slug($name)],
                [
                    'category_id' => Category::where('slug', $category)->value('id'),
                    'name' => $name,
                    'description' => "{$name} made from " . Str::lower($fabric) . ". "
                        . "A {$fit} fit, perfect for " . Str::lower($occasion) . " wear.",
                    'base_price' => $price,
                    'discount_price' => $discount,
                    'is_best_seller' => $best,
                    'is_active' => true,
                ],
            );

            // sync() makes the pivot table hold EXACTLY this list of values for the product:
            // it adds missing links and removes extra ones. Running the seeder again never duplicates anything.
            $product->attributeValues()->sync([
                $valueIds['fabric:' . Str::slug($fabric)],
                $valueIds['fit:' . Str::slug($fit)],
                $valueIds['season:' . Str::slug($season)],
                $valueIds['occasion:' . Str::slug($occasion)],
            ]);

            // Pick the size list that matches the product type.
            $sizes = $sizeType === 'top' ? self::TOP_SIZES : self::BOTTOM_SIZES;

            foreach ($colors as $colorName) {
                // Create the color through the relation, so product_id is filled in automatically.
                $color = $product->colors()->updateOrCreate(
                    ['name' => $colorName],
                    ['hex' => self::COLORS[$colorName]],
                );

                foreach ($sizes as $size) {
                    // One variant per color + size, each with its own stock.
                    $color->variants()->updateOrCreate(
                        ['size' => $size],
                        ['stock' => $this->randomStock()],
                    );
                }
            }
        }
    }

    private function randomStock(): int
    {
        return random_int(1, 100) <= 15 ? 0 : random_int(3, 25);
    }
}
