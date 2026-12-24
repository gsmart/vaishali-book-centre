<?php

namespace App\Providers;

use App\Enums\CategoryType;
use App\Models\Catalogue;
use App\Models\Category;
use App\Models\Design;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Short names stored for images, design types and reviews (also used in the review URL).
        Relation::morphMap(['design' => Design::class, 'catalogue' => Catalogue::class]);

        View::composer('partials.site.footer', fn ($view) => $view->with(
            'footerCategories',
            Category::ofType(CategoryType::Design)->active()->whereNull('parent_id')->ordered()->take(6)->get(),
        ));
    }
}
