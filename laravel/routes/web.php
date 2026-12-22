<?php

use App\Http\Controllers\Admin;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\Site;
use Illuminate\Support\Facades\Route;

/*
| Public site
*/
// TODO(home): port html/index2.html as the home page with the two journeys.
Route::redirect('/', '/boxes')->name('home');

Route::get('/boxes', [Site\BoxCatalogueController::class, 'index'])->name('boxes.index');
Route::get('/boxes/{box:slug}', [Site\BoxCatalogueController::class, 'show'])->name('boxes.show');
Route::post('/boxes/{box:slug}/enquiry', [Site\EnquiryController::class, 'store'])
    ->middleware('throttle:5,1')
    ->name('boxes.enquiry');

// TODO(designs): public design catalogue (approved designs only, watermarked previews).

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
| Admin panel. The role middleware guards each section; policies then check
| every record (for example a designer may only touch their own designs).
*/
Route::middleware(['auth', 'verified'])->prefix('admin')->name('admin.')->group(function () {
    Route::middleware('role:admin,box_manager')->group(function () {
        Route::resource('categories', Admin\CategoryController::class)->except('show');
        Route::resource('boxes', Admin\BoxController::class)->except('show');
        Route::resource('enquiries', Admin\EnquiryController::class)->only(['index', 'show', 'update', 'destroy']);
    });

    Route::middleware('role:admin,designer')->group(function () {
        Route::resource('designs', Admin\DesignController::class);
        Route::post('designs/{design}/submit', [Admin\DesignReviewController::class, 'submit'])->name('designs.submit');
    });

    Route::middleware('role:admin')->group(function () {
        Route::post('designs/{design}/approve', [Admin\DesignReviewController::class, 'approve'])->name('designs.approve');
        Route::post('designs/{design}/reject', [Admin\DesignReviewController::class, 'reject'])->name('designs.reject');
    });
});

require __DIR__.'/auth.php';
