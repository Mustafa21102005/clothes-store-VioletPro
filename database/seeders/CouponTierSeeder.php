<?php

namespace Database\Seeders;

use App\Models\CouponTier;
use Illuminate\Database\Seeder;

class CouponTierSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $tiers = [
            // [spend at least, percent off, maximum discount]
            [100, 10, 25],
            [200, 20, 60],
            [300, 30, 120],
            [500, 35, 250],
        ];

        foreach ($tiers as [$minimum, $percent, $cap]) {
            CouponTier::firstOrCreate(
                ['min_subtotal' => $minimum],
                ['percent' => $percent, 'max_discount' => $cap],
            );
        }
    }
}
