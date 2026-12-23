<?php

namespace App\Providers;

use App\Enums\CategoryType;
use App\Models\Category;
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
        View::composer('partials.site.footer', fn ($view) => $view->with(
            'footerCategories',
            Category::ofType(CategoryType::Design)->active()->whereNull('parent_id')->ordered()->take(6)->get(),
        ));
    }
}
