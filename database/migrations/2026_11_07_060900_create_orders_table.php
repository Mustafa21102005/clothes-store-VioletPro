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
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('status')->default('pending')->index();
            $table->string('payment_method');
            $table->string('payment_status')->default('unpaid');

            // Stripe: the Checkout session this order is paying through, and the actual payment (needed for refunds).
            $table->string('stripe_session_id')->nullable()->unique();
            $table->string('stripe_payment_intent_id')->nullable()->index();

            // Money, always decimal(10, 2). Stored on the order, so history never changes with prices.
            $table->decimal('subtotal', 10, 2);
            $table->decimal('shipping_total', 10, 2)->default(0);
            $table->decimal('discount_total', 10, 2)->default(0);
            $table->decimal('total', 10, 2);

            // The delivery address, COPIED at purchase time. It is NOT a foreign key to addresses, because the customer may edit or delete their saved address later and the order must keep the original.
            $table->string('shipping_label', 40);
            $table->string('shipping_name');
            $table->string('shipping_phone', 20);
            $table->string('shipping_city', 100);
            $table->string('shipping_district', 100)->nullable();
            $table->string('shipping_line');
            $table->string('shipping_postal_code', 10)->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('orders');
    }
};
