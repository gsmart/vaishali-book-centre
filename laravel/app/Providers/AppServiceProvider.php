<?php

namespace App\Providers;

use App\Enums\CategoryType;
use App\Enums\ProductType;
use App\Mail\Transport\OutboxTransport;
use App\Models\Category;
use App\Models\DesignRequest;
use App\Models\User;
use App\Services\Outbox;
use App\Support\Settings;
use Illuminate\Auth\Events\Login;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // One instance per request, so settings are read from the database once.
        $this->app->scoped(Settings::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Short names stored for images, design types, reviews and trending (also used in the review URL).
        Relation::morphMap(ProductType::morphMap() + ['user' => User::class, 'design_request' => DesignRequest::class]);

        Carbon::macro('local', fn (string $format = 'd M Y, H:i') => $this->copy()->setTimezone(config('vbc.timezone'))->format($format));

        Mail::extend('outbox', fn () => new OutboxTransport(app(Outbox::class)));

        Event::listen(Login::class, fn (Login $event) => $event->user->forceFill(['last_login_at' => now()])->saveQuietly());

        View::composer('partials.site.footer', fn ($view) => $view->with(
            'footerCategories',
            Category::ofType(CategoryType::Design)->active()->whereNull('parent_id')->ordered()->take(6)->get(),
        ));
    }
}
