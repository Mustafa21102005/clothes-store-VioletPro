<?php

namespace Database\Seeders;

use App\Models\Attribute;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class AttributeSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $groups = [
            'Fabric' => ['Cotton', 'Linen', 'Denim', 'Wool', 'Polyester', 'Leather'],
            'Fit' => ['Slim', 'Regular', 'Relaxed', 'Oversized'],
            'Season' => ['Spring', 'Summer', 'Autumn', 'Winter', 'All Season'],
            'Occasion' => ['Casual', 'Sport', 'Formal'],
        ];

        foreach ($groups as $name => $values) {
            $attribute = Attribute::updateOrCreate(
                ['slug' => Str::slug($name)],
                ['name' => $name],
            );

            foreach ($values as $value) {
                $attribute->values()->updateOrCreate(
                    ['slug' => Str::slug($value)],
                    ['value' => $value],
                );
            }
        }
    }
}
