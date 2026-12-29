<?php

use App\Http\Controllers\Admin;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\Site;
use App\Http\Middleware\KeepLinkPrivate;
use App\Models\Design;
use App\Models\DesignerProfile;
use App\Models\DesignRequest;
use Illuminate\Support\Facades\Route;

/*
| Public site
*/
Route::get('/', [Site\PageController::class, 'home'])->name('home');
Route::view('/about', 'site.about')->name('about');
Route::view('/photography', 'site.photography')->name('photography');
Route::view('/ai', 'site.ai')->middleware('feature:ai_videos')->name('ai');
// Menu pages that have no content yet. Give each its own view when the content arrives.
foreach (['archive' => 'Archive', 'social-media' => 'Social Media', 'videography' => 'Videography', 'subscription' => 'Subscription'] as $slug => $title) {
    Route::view("/{$slug}", 'site.coming-soon', ['title' => $title])->name($slug);
}

Route::view('/faq', 'site.faq')->name('faq');
Route::get('/catalogue', [Site\CatalogueController::class, 'index'])->name('catalogue.index');
Route::get('/catalogue/{slug}', [Site\CatalogueController::class, 'show'])->name('catalogue.show');

Route::get('/contact', [Site\ContactController::class, 'show'])->name('contact');
Route::post('/contact', [Site\ContactController::class, 'store'])->middleware('throttle:5,1')->name('contact.store');

Route::middleware('feature:designers_gallery')->group(function () {
    Route::get('/designers', [Site\DesignerController::class, 'index'])->name('designers.index');
    Route::get('/designers/{slug}', [Site\DesignerController::class, 'show'])->name('designers.show');
});

Route::middleware('feature:design_studio')->group(function () {
    Route::get('/design-studio', [Site\DesignStudioController::class, 'create'])->name('design-studio');
    Route::post('/design-studio', [Site\DesignStudioController::class, 'store'])->middleware('throttle:5,1')->name('design-studio.store');
});

// A customer's own page, opened with a secret link. Works even while the form above is switched off.
Route::prefix('requests/{designRequest:token}')->name('requests.')->middleware([KeepLinkPrivate::class, 'throttle:60,1'])->group(function () {
    Route::get('/', [Site\RequestTrackingController::class, 'show'])->name('show');
    Route::post('/', [Site\RequestTrackingController::class, 'update'])->middleware('throttle:10,1')->name('update');
    Route::get('/files/{file}', [Site\RequestTrackingController::class, 'file'])->name('file');
    Route::post('/claim', [Site\RequestTrackingController::class, 'claim'])->middleware('auth')->name('claim');
});

Route::get('/designs', [Site\DesignCatalogueController::class, 'index'])->name('designs.index');
Route::get('/designs/{slug}', [Site\DesignCatalogueController::class, 'show'])->name('designs.show');

Route::post('/reviews/{type}/{id}', [Site\ReviewController::class, 'store'])
    ->whereIn('type', ['design', 'catalogue'])->whereNumber('id')
    ->middleware(['feature:reviews', 'auth', 'throttle:5,1'])
    ->name('reviews.store');

Route::get('/boxes', [Site\BoxCatalogueController::class, 'index'])->name('boxes.index');
Route::get('/boxes/{box:slug}', [Site\BoxCatalogueController::class, 'show'])->name('boxes.show');
Route::post('/boxes/{box:slug}/enquiry', [Site\EnquiryController::class, 'store'])
    ->middleware('throttle:5,1')
    ->name('boxes.enquiry');

// Addresses of the static pages in ../html, so links written for them keep working.
foreach ([
    'index' => '/', 'index2' => '/', 'page-about' => '/about', 'page-contact' => '/contact', 'page-faq' => '/faq',
    'photography' => '/photography', 'ai-brand-videos' => '/ai', 'services' => '/photography', 'subscription' => '/subscription',
    'jewellery-catalogue-publishing' => '/catalogue', 'catalogue-1' => '/catalogue/catalogue-1',
    'jewellery-packaging-boxes' => '/boxes', 'fine-jewellery' => '/designs', 'shop-grid-left' => '/designs', 'shop-details' => '/designs',
    'page-login' => '/login', 'page-forgot-password' => '/forgot-password', 'page-my-account' => '/dashboard',
] as $page => $target) {
    Route::redirect("/{$page}.html", $target);
}

/*
| Signed-in area
*/
Route::get('/dashboard', fn () => view('dashboard'))
    ->middleware(['auth', 'verified'])
    ->name('dashboard');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

/*
| Admin panel. The middleware guards each section; policies then check
| every record (for example a designer may only touch their own designs).
*/
Route::middleware(['auth', 'verified'])->prefix('admin')->name('admin.')->group(function () {
    Route::middleware('permission:boxes')->group(function () {
        Route::resource('boxes', Admin\BoxController::class)->except('show');
    });

    Route::middleware('permission:boxes,designs')->group(function () {
        Route::resource('categories', Admin\CategoryController::class)->except('show');
    });

    Route::middleware('permission:enquiries')->group(function () {
        Route::resource('enquiries', Admin\EnquiryController::class)->only(['index', 'show', 'update', 'destroy']);
    });

    // Designers and the team; App\Policies\DesignPolicy decides who may do what.
    Route::middleware('can:viewAny,'.Design::class)->group(function () {
        Route::resource('designs', Admin\DesignController::class);
        Route::post('designs/{design}/submit', [Admin\DesignReviewController::class, 'submit'])->name('designs.submit');
        Route::post('designs/{design}/approve', [Admin\DesignReviewController::class, 'approve'])->name('designs.approve');
        Route::post('designs/{design}/reject', [Admin\DesignReviewController::class, 'reject'])->name('designs.reject');
    });

    // The same people; App\Policies\DesignerProfilePolicy decides who may do what.
    Route::middleware('can:viewAny,'.DesignerProfile::class)->group(function () {
        Route::resource('designers', Admin\DesignerProfileController::class)->only(['index', 'show', 'edit', 'update']);
        Route::post('designers/{designer}/submit', [Admin\DesignerReviewController::class, 'submit'])->name('designers.submit');
        Route::post('designers/{designer}/withdraw', [Admin\DesignerReviewController::class, 'withdraw'])->name('designers.withdraw');
        Route::post('designers/{designer}/approve', [Admin\DesignerReviewController::class, 'approve'])->name('designers.approve');
        Route::post('designers/{designer}/send-back', [Admin\DesignerReviewController::class, 'sendBack'])->name('designers.send-back');
        Route::post('designers/{designer}/unpublish', [Admin\DesignerReviewController::class, 'unpublish'])->name('designers.unpublish');
    });

    // The team and the assigned designer; App\Policies\DesignRequestPolicy decides who may do what.
    Route::middleware('can:viewAny,'.DesignRequest::class)->scopeBindings()->group(function () {
        Route::resource('requests', Admin\DesignRequestController::class)->parameters(['requests' => 'designRequest'])->only(['index', 'create', 'store', 'show', 'destroy']);
        Route::prefix('requests/{designRequest}')->name('requests.')->group(function () {
            Route::put('assign', [Admin\RequestStepController::class, 'assign'])->name('assign');
            Route::put('quote', [Admin\RequestStepController::class, 'quote'])->name('quote');
            Route::post('share', [Admin\RequestStepController::class, 'share'])->name('share');
            Route::post('steps/{step}', [Admin\RequestStepController::class, 'step'])->name('step');
            Route::post('messages', Admin\RequestMessageController::class)->name('messages');
            Route::resource('files', Admin\RequestFileController::class)->only(['store', 'show', 'destroy']);
            Route::resource('payments', Admin\RequestPaymentController::class)->only(['store', 'destroy']);
        });
    });

    Route::middleware('permission:catalogues')->group(function () {
        Route::resource('catalogues', Admin\CatalogueController::class)->except('show');
        Route::resource('design-types', Admin\DesignTypeController::class)->only(['index', 'store', 'update', 'destroy']);
    });

    Route::middleware('permission:website')->group(function () {
        Route::resource('trending', Admin\TrendingController::class)->only(['index', 'store', 'update', 'destroy']);
        Route::resource('reviews', Admin\ReviewController::class)->only(['index', 'update', 'destroy']);
    });

    Route::middleware('permission:people')->group(function () {
        Route::resource('users', Admin\UserController::class)->except(['show', 'destroy']);
        Route::post('users/{user}/link', [Admin\UserAccessController::class, 'link'])->name('users.link');
        Route::put('users/{user}/status', [Admin\UserAccessController::class, 'status'])->name('users.status');
    });

    Route::middleware('role:admin')->group(function () {
        Route::get('features', [Admin\FeatureController::class, 'edit'])->name('features.edit');
        Route::put('features', [Admin\FeatureController::class, 'update'])->name('features.update');
        Route::get('quote-defaults', [Admin\QuoteDefaultsController::class, 'edit'])->name('quote-defaults.edit');
        Route::put('quote-defaults', [Admin\QuoteDefaultsController::class, 'update'])->name('quote-defaults.update');
        Route::resource('outbox', Admin\OutboxController::class)->only(['index', 'show', 'store', 'update'])->parameters(['outbox' => 'message']);
        Route::get('activity', Admin\ActivityController::class)->name('activity');
    });
});

require __DIR__.'/auth.php';
