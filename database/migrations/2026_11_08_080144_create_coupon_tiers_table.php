<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('coupon_tiers', function (Blueprint $table) {
            $table->id();
            $table->decimal('min_subtotal', 10, 2)->unique(); // "spend at least this much..."
            $table->unsignedTinyInteger('percent'); // "...and earn this percentage off"
            $table->decimal('max_discount', 10, 2)->nullable(); // the cap printed on the coupon
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('coupon_tiers');
    }
};
