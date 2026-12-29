<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Master list: the file formats a design is available in (PS, CDR, AI...).
        Schema::create('design_types', function (Blueprint $table) {
            $table->id();
            $table->string('name', 60)->unique();
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('catalogues', function (Blueprint $table) {
            $table->id();
            $table->string('code', 40)->unique();          // e.g. VBC-C-0001
            $table->string('title', 160);
            $table->string('slug', 180)->unique();
            $table->text('description')->nullable();
            $table->text('specifications')->nullable();    // "Label: value", one per line
            $table->unsignedInteger('price_paise')->default(0);
            $table->string('preview_image')->nullable();
            $table->unsignedInteger('sold_count')->default(0);
            $table->unsignedBigInteger('rank_score')->default(0)->index(); // see App\Support\ProductRank
            $table->boolean('is_featured')->default(false);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::table('designs', function (Blueprint $table) {
            $table->unsignedInteger('sold_count')->default(0);
            $table->unsignedBigInteger('rank_score')->default(0)->index();
        });

        // Shared by designs and catalogues.
        Schema::create('design_typeables', function (Blueprint $table) {
            $table->foreignId('design_type_id')->constrained()->cascadeOnDelete();
            $table->morphs('design_typeable');
            $table->primary(['design_type_id', 'design_typeable_id', 'design_typeable_type'], 'design_typeables_primary');
        });

        Schema::create('product_images', function (Blueprint $table) {
            $table->id();
            $table->morphs('imageable');
            $table->string('path');
            $table->timestamps();
        });

        Schema::create('reviews', function (Blueprint $table) {
            $table->id();
            $table->morphs('reviewable');
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('rating');
            $table->text('comment');
            $table->timestamp('approved_at')->nullable()->index(); // public only once approved
            $table->timestamps();
            $table->unique(['user_id', 'reviewable_type', 'reviewable_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reviews');
        Schema::dropIfExists('product_images');
        Schema::dropIfExists('design_typeables');
        Schema::table('designs', function (Blueprint $table) {
            $table->dropIndex(['rank_score']);
            $table->dropColumn(['sold_count', 'rank_score']);
        });
        Schema::dropIfExists('catalogues');
        Schema::dropIfExists('design_types');
    }
};
