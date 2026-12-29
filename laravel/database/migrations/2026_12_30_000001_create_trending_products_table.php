<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // The owner's picks for Trending Products on the home page.
        Schema::create('trending_products', function (Blueprint $table) {
            $table->id();
            $table->string('product_type', 20);      // see App\Enums\ProductType
            $table->unsignedBigInteger('product_id');
            $table->unsignedInteger('position');
            $table->timestamps();
            $table->unique(['product_type', 'product_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('trending_products');
    }
};
