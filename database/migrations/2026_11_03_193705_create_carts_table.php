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
        Schema::create('carts', function (Blueprint $table) {
            $table->id();

            // A logged-in user has exactly ONE cart: unique() enforces it. Also nullable because a guest's cart has no user.
            $table->foreignId('user_id')->nullable()->unique()->constrained()->cascadeOnDelete();

            // A guest's cart is found through this random id (a UUID), which we keep in their session.
            $table->uuid('token')->nullable()->unique();

            // A guest's email, filled in when they start checkout, so we can contact them. Logged-in users already have one.
            $table->string('email')->nullable();
            $table->timestamp('reminder_sent_at')->nullable();

            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('carts');
    }
};
