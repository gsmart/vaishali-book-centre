<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('designer_profiles', function (Blueprint $table) {
            $table->id(); // also the public number, e.g. VBC Designer 01
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();

            // The working copy.
            $table->string('display_name', 80)->nullable();
            $table->boolean('show_name')->default(false);
            $table->string('specialisation', 120)->nullable();
            $table->unsignedTinyInteger('experience_years')->nullable();
            $table->text('about')->nullable();
            $table->string('project_types', 300)->nullable();
            $table->json('skills')->nullable();
            $table->json('styles')->nullable();
            $table->json('jewellery_types')->nullable();   // category ids
            $table->unsignedInteger('price_from_paise')->nullable();
            $table->unsignedInteger('price_to_paise')->nullable();
            $table->json('portfolio')->nullable();         // paths of watermarked photos

            $table->string('status', 12)->default('draft')->index();
            $table->text('review_note')->nullable();
            $table->timestamp('submitted_at')->nullable();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamp('consented_at')->nullable();
            $table->foreignId('consent_recorded_by')->nullable()->constrained('users')->nullOnDelete();

            // The approved copy visitors see. Null: not on the site.
            $table->json('published')->nullable();
            $table->timestamp('published_at')->nullable()->index();
            $table->boolean('is_demo')->default(false);
            $table->timestamps();
        });

        DB::table('users')->where('role', 'designer')->orderBy('id')->pluck('id')->each(
            fn (int $id) => DB::table('designer_profiles')->insert(['user_id' => $id, 'created_at' => now(), 'updated_at' => now()]),
        );
    }

    public function down(): void
    {
        Schema::dropIfExists('designer_profiles');
    }
};
