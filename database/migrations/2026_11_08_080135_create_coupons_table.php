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
        Schema::create('coupons', function (Blueprint $table) {
            $table->id();
            $table->string('code', 40)->unique();

            // Who may use it. nullable = anyone could use it (reserved for public promo codes later).
            $table->foreignId('user_id')->nullable()->constrained()->cascadeOnDelete();

            // The order that EARNED this coupon. unique() guarantees one reward per order.
            // (NULLs don't count as duplicates, so admin coupons, which have null here, are fine.)
            $table->foreignId('earned_from_order_id')->nullable()->unique()->constrained('orders')->nullOnDelete();
            $table->string('source', 20); // 'auto' (earned), 'admin' (gift) or 'promo' (a public code anyone can use)
            $table->unsignedTinyInteger('percent');
            $table->unsignedInteger('max_uses')->nullable(); // promo only: total uses allowed. null = unlimited
            $table->boolean('once_per_customer')->default(false); // promo only: true = each customer can use it once
            $table->unsignedInteger('times_used')->default(0); // how many orders used it (a cancelled order gives its use back)
            $table->decimal('max_discount', 10, 2)->nullable(); // the most this coupon can take off; null = no limit
            $table->decimal('min_subtotal', 10, 2)->default(0); // the cart must reach this amount to use it
            $table->timestamp('expires_at')->nullable(); // null = never expires
            $table->timestamp('used_at')->nullable(); // one-time coupons only. null = still available

            // Home page banner (promo only). Only ONE code is featured at a time; the controller keeps it that way.
            $table->boolean('is_featured')->default(false)->index();
            // The admin's own wording for the banner. Empty = the banner builds a default from the promo's data.
            $table->string('banner_title', 60)->nullable();
            $table->string('banner_text', 140)->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('coupons');
    }
};
