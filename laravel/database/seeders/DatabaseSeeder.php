<?php

namespace Database\Seeders;

use App\Enums\CategoryType;
use App\Enums\DesignStatus;
use App\Enums\Role;
use App\Models\Box;
use App\Models\Category;
use App\Models\Design;
use App\Models\DesignType;
use App\Models\Enquiry;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Demo data for local development only. Every account uses the password
 * "password". Do not run this on the live server.
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        if (app()->isProduction()) {
            $this->command?->warn('Skipping demo data in production.');

            return;
        }

        $owner = User::factory()->create(['name' => 'Owner', 'email' => 'owner@example.com', 'role' => Role::Admin]);
        $designer = User::factory()->create(['name' => 'Demo Designer', 'email' => 'designer@example.com', 'role' => Role::Designer]);
        User::factory()->boxManager()->create(['name' => 'Demo Staff', 'email' => 'boxes@example.com']);
        User::factory()->create(['name' => 'Demo Jeweller', 'email' => 'jeweller@example.com', 'role' => Role::Jeweller]);

        $designCategories = collect(['Necklaces', 'Earrings', 'Rings', 'Bracelets', 'Pendants'])
            ->map(fn (string $name, int $i) => Category::create([
                'type' => CategoryType::Design, 'name' => $name, 'sort_order' => $i,
            ]));

        $boxCategories = collect(['Ring boxes', 'Necklace boxes', 'Earring boxes', 'Pendant boxes', 'Custom packaging'])
            ->map(fn (string $name, int $i) => Category::create([
                'type' => CategoryType::Box, 'name' => $name, 'sort_order' => $i,
            ]));

        // Owner designs (approved) and a designer's submissions in different states.
        foreach ($designCategories as $category) {
            Design::factory()->count(3)->approved()->create([
                'designer_id' => $owner->id,
                'category_id' => $category->id,
            ]);
        }

        foreach ([DesignStatus::Draft, DesignStatus::Submitted, DesignStatus::Approved, DesignStatus::Rejected] as $status) {
            Design::factory()->status($status)->create([
                'designer_id' => $designer->id,
                'category_id' => $designCategories->random()->id,
                'review_note' => $status === DesignStatus::Rejected ? 'Please add a side view.' : null,
            ]);
        }

        Design::all()->each(fn (Design $design) => $design->designTypes()->attach(DesignType::inRandomOrder()->take(2)->pluck('id')));

        foreach ($boxCategories as $category) {
            Box::factory()->count(4)->create(['category_id' => $category->id]);
        }

        $this->call([DemoDesignersSeeder::class, DemoLibrarySeeder::class]);

        Box::query()->inRandomOrder()->take(3)->get()->each(function (Box $box) {
            Enquiry::factory()->create(['box_id' => $box->id, 'box_code' => $box->code]);
        });
    }
}
