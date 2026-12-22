<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        User::factory()->create([
            'name' => 'Admin',
            'email' => 'admin@gmail.com',
            'is_admin' => true,
        ]);

        $this->call([
            UserSeeder::class,
            AttributeSeeder::class,
            CatalogSeeder::class,
            ProductImageSeeder::class,
            AddressCategorySeeder::class,
            CouponTierSeeder::class,
            TestimonialSeeder::class,
        ]);
    }
}
