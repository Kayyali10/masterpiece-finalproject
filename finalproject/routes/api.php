<?php

use Illuminate\Support\Facades\Route;

// User Controllers
use App\Http\Controllers\API\User\AuthController as UserAuthController;
use App\Http\Controllers\API\User\ProfileController as UserProfileController;

// Admin Controllers
use App\Http\Controllers\API\Admin\AuthController as AdminAuthController;
use App\Http\Controllers\API\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\API\Admin\UserController as AdminUserController;
use App\Http\Controllers\API\Admin\CreatureReportController as AdminCreatureReportController;
use App\Http\Controllers\API\Admin\BiteReportController as AdminBiteReportController;
use App\Http\Controllers\API\Admin\SpeciesController as AdminSpeciesController;
use App\Http\Controllers\API\Admin\SpeciesArticleController as AdminSpeciesArticleController;
use App\Http\Controllers\API\Admin\DonationController as AdminDonationController;
use App\Http\Controllers\API\Admin\ContactMessageController as AdminContactMessageController;
use App\Http\Controllers\API\Admin\NotificationController as AdminNotificationController;
use App\Http\Controllers\API\Admin\SpeciesCategoryController as AdminSpeciesCategoryController;


/*
|--------------------------------------------------------------------------
| User API Routes
|--------------------------------------------------------------------------
*/

Route::prefix('user')->group(function () {

    // Public Authentication Routes
    Route::post('/register', [UserAuthController::class, 'register']);
    Route::post('/login', [UserAuthController::class, 'login']);

    // Protected User Routes
    Route::middleware(['auth:sanctum', 'user'])->group(function () {

        // Authentication Routes
        Route::post('/logout', [UserAuthController::class, 'logout']);

        // Profile Routes
        Route::prefix('profile')->group(function () {

            Route::get('/', [UserProfileController::class, 'show']);

            Route::patch('/', [UserProfileController::class, 'update']);

            Route::patch('/password', [UserProfileController::class, 'changePassword']);

        });

    });

});


/*
|--------------------------------------------------------------------------
| Admin API Routes
|--------------------------------------------------------------------------
*/

Route::prefix('admin')->group(function () {

    // Public Authentication Routes
    Route::post('/login', [AdminAuthController::class, 'login']);

    // Protected Admin Routes
    Route::middleware(['auth:sanctum', 'admin'])->group(function () {

        // Authentication Routes
        Route::post('/logout', [AdminAuthController::class, 'logout']);


        /*
        |--------------------------------------------------------------------------
        | Dashboard Routes
        |--------------------------------------------------------------------------
        */

        Route::prefix('dashboard')->group(function () {

            Route::get('/', [AdminDashboardController::class, 'index']);

            Route::get('/users', [AdminDashboardController::class, 'userStatistics']);

            Route::get('/reports', [AdminDashboardController::class, 'reportStatistics']);

            Route::get('/species', [AdminDashboardController::class, 'speciesStatistics']);

            Route::get('/donations', [AdminDashboardController::class, 'donationStatistics']);

            Route::get('/recent-activities', [AdminDashboardController::class, 'recentActivities']);

        });


        /*
        |--------------------------------------------------------------------------
        | Users Management Routes
        |--------------------------------------------------------------------------
        */

        Route::prefix('users')->group(function () {

            Route::get('/', [AdminUserController::class, 'index']);

            Route::get('/trashed', [AdminUserController::class, 'trashed']);

            Route::post('/', [AdminUserController::class, 'store']);

            Route::get('/{id}', [AdminUserController::class, 'show'])
                ->whereNumber('id');

            Route::patch('/{id}', [AdminUserController::class, 'update'])
                ->whereNumber('id');

            Route::delete('/{id}', [AdminUserController::class, 'destroy'])
                ->whereNumber('id');

            Route::patch('/{id}/restore', [AdminUserController::class, 'restore'])
                ->whereNumber('id');

        });


        /*
        |--------------------------------------------------------------------------
        | Creature Reports Management Routes
        |--------------------------------------------------------------------------
        */

        Route::prefix('creature-reports')->group(function () {

            Route::get('/', [AdminCreatureReportController::class, 'index']);

            Route::get('/statistics', [AdminCreatureReportController::class, 'statistics']);

            Route::get('/{id}', [AdminCreatureReportController::class, 'show'])
                ->whereNumber('id');

            Route::patch('/{id}/status', [AdminCreatureReportController::class, 'updateStatus'])
                ->whereNumber('id');

        });


        /*
        |--------------------------------------------------------------------------
        | Bite Reports Management Routes
        |--------------------------------------------------------------------------
        */

        Route::prefix('bite-reports')->group(function () {

            Route::get('/', [AdminBiteReportController::class, 'index']);

            Route::get('/statistics', [AdminBiteReportController::class, 'statistics']);

            Route::get('/{id}', [AdminBiteReportController::class, 'show'])
                ->whereNumber('id');

            Route::patch('/{id}/status', [AdminBiteReportController::class, 'updateStatus'])
                ->whereNumber('id');

        });


        /*
        |--------------------------------------------------------------------------
        | Species Management Routes
        |--------------------------------------------------------------------------
        */

        Route::prefix('species')->group(function () {

            Route::get('/', [AdminSpeciesController::class, 'index']);

            Route::get('/statistics', [AdminSpeciesController::class, 'statistics']);

            Route::post('/', [AdminSpeciesController::class, 'store']);

            Route::get('/{id}', [AdminSpeciesController::class, 'show'])
                ->whereNumber('id');

            Route::patch('/{id}', [AdminSpeciesController::class, 'update'])
                ->whereNumber('id');

            Route::patch('/{id}/publish-status', [AdminSpeciesController::class, 'updatePublishStatus'])
                ->whereNumber('id');

            Route::delete('/{id}', [AdminSpeciesController::class, 'destroy'])
                ->whereNumber('id');

        });

        /*
        |--------------------------------------------------------------------------
        | Species Categories Routes
        |--------------------------------------------------------------------------
        */
        Route::prefix('species-categories')->group(function () {

            Route::get(
                '/',
                [AdminSpeciesCategoryController::class, 'index']
            );

            Route::get(
                '/statistics',
                [AdminSpeciesCategoryController::class, 'statistics']
            );

            Route::get(
                '/options',
                [AdminSpeciesCategoryController::class, 'options']
            );

            Route::get(
                '/{id}',
                [AdminSpeciesCategoryController::class, 'show']
            )->whereNumber('id');

            Route::post(
                '/',
                [AdminSpeciesCategoryController::class, 'store']
            );

            Route::patch(
                '/{id}',
                [AdminSpeciesCategoryController::class, 'update']
            )->whereNumber('id');

            Route::patch(
                '/{id}/status',
                [AdminSpeciesCategoryController::class, 'updateStatus']
            )->whereNumber('id');

            Route::delete(
                '/{id}',
                [AdminSpeciesCategoryController::class, 'destroy']
            )->whereNumber('id');

        });


        /*
        |--------------------------------------------------------------------------
        | Species Articles Management Routes
        |--------------------------------------------------------------------------
        */



        Route::prefix('species-articles')->group(function () {

            Route::get(
                '/',
                [AdminSpeciesArticleController::class, 'index']
            );

            Route::get(
                '/statistics',
                [AdminSpeciesArticleController::class, 'statistics']
            );

            Route::get(
                '/species-options',
                [AdminSpeciesArticleController::class, 'speciesOptions']
            );

            Route::get(
                '/{id}',
                [AdminSpeciesArticleController::class, 'show']
            )->whereNumber('id');

            Route::post(
                '/',
                [AdminSpeciesArticleController::class, 'store']
            );

            Route::patch(
                '/{id}',
                [AdminSpeciesArticleController::class, 'update']
            )->whereNumber('id');

            Route::delete(
                '/{id}',
                [AdminSpeciesArticleController::class, 'destroy']
            )->whereNumber('id');


            // Article Sections Routes

            Route::post(
                '/{id}/sections',
                [AdminSpeciesArticleController::class, 'storeSection']
            )->whereNumber('id');

            Route::patch(
                '/{id}/sections/reorder',
                [AdminSpeciesArticleController::class, 'reorderSections']
            )->whereNumber('id');

            Route::patch(
                '/{id}/sections/{sectionId}',
                [AdminSpeciesArticleController::class, 'updateSection']
            )->whereNumber(['id', 'sectionId']);

            Route::delete(
                '/{id}/sections/{sectionId}',
                [AdminSpeciesArticleController::class, 'destroySection']
            )->whereNumber(['id', 'sectionId']);

        });



        /*
        |--------------------------------------------------------------------------
        | Donations Management Routes
        |--------------------------------------------------------------------------
        */

        Route::prefix('donations')->group(function () {

            Route::get('/', [AdminDonationController::class, 'index']);

            Route::get('/statistics', [AdminDonationController::class, 'statistics']);

            Route::get('/monthly-statistics', [AdminDonationController::class, 'monthlyStatistics']);

            Route::get('/payment-methods', [AdminDonationController::class, 'paymentMethods']);

            Route::get('/{id}', [AdminDonationController::class, 'show'])
                ->whereNumber('id');

        });

        /*
        |--------------------------------------------------------------------------
        | Contact Messages Management Routes
        |--------------------------------------------------------------------------
        */

        Route::prefix('contact-messages')->group(function () {

            Route::get('/', [AdminContactMessageController::class, 'index']);

            Route::get('/statistics', [AdminContactMessageController::class, 'statistics']);

            Route::get('/{id}', [AdminContactMessageController::class, 'show'])
                ->whereNumber('id');

            Route::patch('/{id}/status', [AdminContactMessageController::class, 'updateStatus'])
                ->whereNumber('id');

            Route::post('/{id}/reply', [AdminContactMessageController::class, 'reply'])
                ->whereNumber('id');

            Route::patch('/{id}/reply', [AdminContactMessageController::class, 'updateReply'])
                ->whereNumber('id');

            Route::delete('/{id}', [AdminContactMessageController::class, 'destroy'])
                ->whereNumber('id');

        });


        /*
        |--------------------------------------------------------------------------
        | Admin Notifications Routes
        |--------------------------------------------------------------------------
        */

        Route::prefix('notifications')->group(function () {

            Route::get('/', [
                AdminNotificationController::class,
                'index'
            ]);

            Route::get('/latest', [
                AdminNotificationController::class,
                'latest'
            ]);

            Route::get('/unread-count', [
                AdminNotificationController::class,
                'unreadCount'
            ]);

            Route::patch('/mark-all-as-read', [
                AdminNotificationController::class,
                'markAllAsRead'
            ]);

            Route::delete('/clear-read', [
                AdminNotificationController::class,
                'clearRead'
            ]);

            Route::get('/{id}', [
                AdminNotificationController::class,
                'show'
            ])->whereNumber('id');

            Route::patch('/{id}/read', [
                AdminNotificationController::class,
                'markAsRead'
            ])->whereNumber('id');

            Route::patch('/{id}/unread', [
                AdminNotificationController::class,
                'markAsUnread'
            ])->whereNumber('id');

            Route::delete('/{id}', [
                AdminNotificationController::class,
                'destroy'
            ])->whereNumber('id');

        });



    });

});
