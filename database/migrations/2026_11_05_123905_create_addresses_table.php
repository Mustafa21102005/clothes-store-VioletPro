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
        Schema::create('addresses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete()->cascadeOnUpdate();
            $table->foreignId('address_category_id')->constrained()->cascadeOnDelete();
            $table->string('recipient_name'); // who receives the package (may differ from the account name)
            $table->string('phone', 20);
            $table->string('city', 100);
            $table->string('district', 100)->nullable(); // the neighborhood, optional
            $table->string('line'); // street and building, e.g. "Example Street 3612"
            $table->string('postal_code', 10)->nullable();
            $table->boolean('is_default')->default(false); // the address preselected at checkout
            $table->timestamps();

            // One address per category for each customer (one Home, one Work, one of each custom category).
            $table->unique(['user_id', 'address_category_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('addresses');
    }
};
