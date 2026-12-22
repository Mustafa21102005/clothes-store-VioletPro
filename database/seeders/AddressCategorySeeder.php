<?php

namespace Database\Seeders;

use App\Models\AddressCategory;
use Illuminate\Database\Seeder;

class AddressCategorySeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        foreach (['Home', 'Work'] as $name) {
            // user_id => null marks them as built-in.
            AddressCategory::firstOrCreate(['user_id' => null, 'name' => $name]);
        }
    }
}
