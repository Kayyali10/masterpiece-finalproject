<?php

use Illuminate\Support\Facades\Route;
use Laravel\Socialite\Facades\Socialite;
use App\Http\Controllers\API\User\AuthController;

Route::get('/', function () {
    return view('welcome');
});

// Google Authentication
Route::get('/auth/google/redirect', [
    AuthController::class,
    'googleRedirect'
]);

Route::get('/auth/google/callback', [
    AuthController::class,
    'googleCallback'
]);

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

});
