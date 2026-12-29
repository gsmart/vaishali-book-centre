<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('designs', function (Blueprint $table) {
            $table->id();
            // Owner designs belong to the admin user; designer submissions to that designer.
            $table->foreignId('designer_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('category_id')->constrained('categories')->restrictOnDelete();
            $table->string('code', 40)->unique();          // public design ID, e.g. VBC-D-0001
            $table->string('title', 160);
            $table->string('slug', 180)->unique();
            $table->text('description')->nullable();
            $table->text('specifications')->nullable();
            $table->unsignedInteger('price_paise')->default(0); // money in minor units
            $table->string('status', 12)->default('draft')->index();
            $table->text('review_note')->nullable();       // admin feedback on rejection
            $table->timestamp('submitted_at')->nullable();
            $table->timestamp('reviewed_at')->nullable();
            // Watermarked, reduced-size preview only. Originals are NOT stored here.
            // TODO(downloads): originals go on a private disk with entitlement checks.
            $table->string('preview_image')->nullable();
            $table->boolean('is_featured')->default(false);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('designs');
    }
};
