<?php

use App\Support\ProductRank;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Moves the nine catalogue covers that used to be listed in config/vbc.php into
 * the database, adds the first design types and ranks the existing designs.
 */
return new class extends Migration
{
    public function up(): void
    {
        $now = now();

        foreach (['PS', 'CDR', 'AI', 'EPS', 'Hand sketch'] as $i => $name) {
            DB::table('design_types')->insert(['name' => $name, 'sort_order' => $i, 'created_at' => $now, 'updated_at' => $now]);
        }

        foreach (range(1, 9) as $n) {
            // One second apart so they keep their old order (newest first).
            $created = $now->copy()->subSeconds($n);
            DB::table('catalogues')->insert([
                'code' => sprintf('VBC-C-%04d', $n),
                'title' => "Catalogue {$n}",
                'slug' => "catalogue-{$n}",
                'preview_image' => 'theme/media/catalogue-downloads/img_'.(3870 + $n).'-closeup.webp',
                'rank_score' => ProductRank::score(0, $created) + 9 - $n,
                'created_at' => $created,
                'updated_at' => $now,
            ]);
        }

        DB::table('designs')->select(['id', 'created_at'])->orderBy('id')->each(
            fn ($design) => DB::table('designs')->where('id', $design->id)
                ->update(['rank_score' => ProductRank::score(0, Carbon::parse($design->created_at ?? $now))])
        );
    }

    public function down(): void
    {
        // The tables themselves are dropped by the previous migration.
    }
};
