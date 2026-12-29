<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('digital_titles', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->string('slug')->unique();
            $table->string('edition')->nullable();
            $table->text('description')->nullable();
            $table->foreignId('category_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignId('catalogue_id')->nullable()->constrained()->nullOnDelete();
            $table->boolean('is_free')->default(false);
            $table->unsignedBigInteger('price_paise')->default(0);
            $table->unsignedSmallInteger('months')->default(12);
            $table->string('preview_pages')->nullable();
            $table->timestamp('rights_cleared_at')->nullable();
            $table->string('rights_note', 500)->nullable();
            $table->boolean('is_active')->default(false);
            $table->boolean('is_demo')->default(false);
            $table->string('pdf_path')->nullable();
            $table->string('pdf_name')->nullable();
            $table->string('page_folder')->nullable();
            $table->unsignedSmallInteger('pages_total')->default(0);
            $table->unsignedSmallInteger('pages_ready')->default(0);
            $table->timestamps();
            $table->index(['is_active', 'is_free']);
        });

        Schema::create('access_plans', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('description', 500)->nullable();
            $table->string('scope', 20);
            $table->foreignId('category_id')->nullable()->constrained()->restrictOnDelete();
            $table->boolean('includes_vault')->default(false);
            $table->unsignedBigInteger('price_paise');
            $table->unsignedSmallInteger('months');
            $table->boolean('is_active')->default(false);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->morphs('item');
            // Kept as sold, whatever happens to the item later.
            $table->string('item_name');
            $table->unsignedSmallInteger('months');
            $table->unsignedBigInteger('amount_paise');
            $table->string('status', 20)->default('pending')->index();
            $table->string('driver', 20);
            $table->boolean('is_test')->default(false);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('paid_at')->nullable();
            $table->timestamps();
        });

        Schema::create('access_grants', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->morphs('item');
            $table->foreignId('order_id')->unique()->constrained()->restrictOnDelete();
            $table->timestamp('starts_at');
            $table->timestamp('ends_at');
            $table->timestamp('revoked_at')->nullable();
            $table->timestamps();
            $table->index(['user_id', 'ends_at']);
        });

        Schema::table('designs', function (Blueprint $table) {
            $table->string('licence', 20)->nullable();
            $table->boolean('is_members_only')->default(false);
        });
    }

    public function down(): void
    {
        Schema::table('designs', fn (Blueprint $table) => $table->dropColumn(['licence', 'is_members_only']));
        Schema::dropIfExists('access_grants');
        Schema::dropIfExists('orders');
        Schema::dropIfExists('access_plans');
        Schema::dropIfExists('digital_titles');
    }
};
