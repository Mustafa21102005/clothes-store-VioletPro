<?php

namespace App\Console\Commands;

use App\Actions\IssueCoupon;
use App\Models\User;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('coupons:send {email : The customer\'s email} {percent : 1 to 100} {--max= : Maximum discount in dollars} {--min=0 : Minimum order subtotal} {--days= : How many days it stays valid}')]
#[Description('Create a coupon for a customer and email it to them (a temporary admin tool)')]
class SendCoupon extends Command
{
    /**
     * Execute the console command.
     */
    public function handle(IssueCoupon $issueCoupon): int
    {
        $user = User::where('email', $this->argument('email'))->first();

        if (! $user) {
            $this->error('There is no customer with that email.');
            return self::FAILURE;
        }

        $percent = (int) $this->argument('percent');

        if ($percent < 1 || $percent > 100) {
            $this->error('The percent must be between 1 and 100.');
            return self::FAILURE;
        }

        $coupon = $issueCoupon->handle(
            $user,
            $percent,
            'admin',
            $this->option('max') !== null ? (float) $this->option('max') : null,
            (float) $this->option('min'),
            $this->option('days') !== null ? (int) $this->option('days') : null,
        );

        $this->info("Coupon {$coupon->code} ({$coupon->percent}% off) sent to {$user->email}.");

        return self::SUCCESS;
    }
}
