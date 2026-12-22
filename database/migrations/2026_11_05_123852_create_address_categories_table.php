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
        Schema::create('address_categories', function (Blueprint $table) {
            $table->id();

            // null = a built-in category (Home, Work) that every customer sees.
            // A number = a category created by that customer, visible only to them.
            $table->foreignId('user_id')->nullable()->constrained()->cascadeOnDelete()->cascadeOnUpdate();
            $table->string('name', 40);
            $table->timestamps();

            // A customer can't have two categories with the same name. (MySQL's default collation ignores
            // upper/lower case, so "home" and "Home" count as the same.) NULLs are never equal to each other
            // in a unique index, so the built-in rows are protected by the seeder instead.
            $table->unique(['user_id', 'name']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('address_categories');
    }
};
