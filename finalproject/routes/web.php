<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\API\User\AuthController;
use App\Http\Controllers\Web\User\HomeController;

// User Web Routes
Route::middleware('locale')->group(function () {

    Route::get('/', [HomeController::class, 'index'])
        ->name('user.home');

    Route::view('/profile', 'user.profile')->name('user.profile');
    Route::view('/notifications', 'user.notifications')->name('user.notifications');

    Route::get('/login', function () {
        return view('user.auth.login');
    })->name('user.login');

    Route::get('/register', function () {
        return view('user.auth.register');
    })->name('user.register');

    Route::get('/encyclopedia', function () {
        return view('user.encyclopedia.index');
    })->name('user.encyclopedia.index');

    Route::get('/encyclopedia/{slug}', function (string $slug) {
        return view('user.encyclopedia.show', compact('slug'));
    })->name('user.encyclopedia.show');

    Route::get('/identify', function () {
        return view('user.identification.index');
    })->name('user.identification.index');
     

Route::prefix('reports')->name('user.reports.')->group(function () {

    Route::view('/', 'user.reports.index')
        ->name('index');

    Route::view('/creature', 'user.reports.creature')
        ->name('creature');

    Route::view('/bite', 'user.reports.bite')
        ->name('bite');

    Route::view('/my', 'user.reports.history')
        ->name('history');

    Route::get('/{type}/{id}', function (string $type, int $id) {
        return view('user.reports.show', compact('type', 'id'));
    })
        ->where('type', 'creature|bite')
        ->whereNumber('id')
        ->name('show');
});

Route::prefix('store')->name('user.store.')->group(function () {

    Route::view('/', 'user.store.index')
        ->name('index');

    Route::view('/cart', 'user.store.cart')
        ->name('cart');

    Route::view('/checkout', 'user.store.checkout')
        ->name('checkout');

    Route::view('/orders', 'user.store.orders.index')
        ->name('orders.index');

    Route::get('/orders/{id}', function (int $id) {

        return view('user.store.orders.show', compact('id'));

    })->whereNumber('id')->name('orders.show');

    Route::get('/{slug}', function (string $slug) {

        return view('user.store.show', compact('slug'));

    })->name('show');

});

// Donations
Route::prefix('donations')->name('user.donations.')->group(function () {

        Route::view('/', 'user.donations.index')
            ->name('index');

        Route::view('/my', 'user.donations.history')
            ->name('history');

    });



});

// Google Authentication
Route::get('/auth/google/redirect', [
    AuthController::class,
    'googleRedirect'
])->middleware('throttle:20,1,oauth');

Route::get('/auth/google/callback', [
    AuthController::class,
    'googleCallback'
])->middleware('throttle:20,1,oauth');

// Language
Route::post('/language/{locale}', function (string $locale) {
    return back()->withCookie(cookie('user_locale', $locale, 525600));
})->whereIn('locale', ['ar', 'en'])->name('user.language');


// Admin Web Routes
Route::prefix('admin')->name('admin.')->group(function () {

    Route::get('/login', function () {
        return view('admin.auth.login');
    })->name('login');

    Route::get('/dashboard', function () {
        return view('admin.dashboard');
    })->name('dashboard');

    Route::get('/users', function () {
        return view('admin.users.index');
    })->name('users.index');

    // Creature Reports
    Route::get('/creature-reports', function () {
        return view('admin.creature-reports.index');
    })->name('creature-reports.index');

    // Bite Reports
    Route::get('/bite-reports', function () {
        return view('admin.bite-reports.index');
    })->name('bite-reports.index');

    // Species
    Route::get('/species', function () {
        return view('admin.species.index');
    })->name('species.index');

    // Species Categories
    Route::get('/species-categories', function () {
        return view('admin.species-categories.index');
    })->name('species-categories.index');

    // Species Articles
    Route::get('/species-articles', function () {
        return view('admin.species-articles.index');
    })->name('species-articles.index');

    // Donations
    Route::get('/donations', function () {
        return view('admin.donations.index');
    })->name('donations.index');

    // Contact Messages
    Route::get('/contact-messages', function () {
        return view('admin.contact-messages.index');
    })->name('contact-messages.index');

    // Store Dashboard
    Route::get('/store-dashboard', function () {
        return view('admin.store-dashboard.index');
    })->name('store-dashboard.index');

    //Product Categories
    Route::get('/product-categories', function () {
        return view('admin.product-categories.index');
    })->name('product-categories.index');


    //products
    Route::get('/products', function () {
        return view('admin.products.index');
    })->name('products.index');

    // orders
    Route::get('/orders', function () {
        return view('admin.orders.index');
    })->name('orders.index');

    //payments
    Route::get('/payments', function () {
        return view('admin.payments.index');
    })->name('payments.index');



});
