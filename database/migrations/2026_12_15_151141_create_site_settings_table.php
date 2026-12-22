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
        Schema::create('site_settings', function (Blueprint $table) {
            $table->id();

            // Footer contact details
            $table->string('contact_email');
            $table->string('contact_phone', 30);
            $table->string('contact_address');
            $table->string('contact_hours');

            // The "Our history" section on the home page
            $table->string('history_title');
            $table->text('history_description'); // paragraphs separated by a blank line
            $table->string('history_image_path')->nullable(); // a file on the "public" disk
            $table->json('history_milestones')->nullable(); // [{year, title, text}, ...]
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('site_settings');
    }
};
