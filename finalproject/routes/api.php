<?php

use Illuminate\Support\Facades\Route;

// User Controllers
use App\Http\Controllers\API\User\AuthController as UserAuthController;
use App\Http\Controllers\API\User\ProfileController as UserProfileController;
use App\Http\Controllers\API\User\SpeciesCategoryController as UserSpeciesCategoryController;
use App\Http\Controllers\API\User\SpeciesController as UserSpeciesController;
use App\Http\Controllers\API\User\SpeciesArticleController as UserSpeciesArticleController;
use App\Http\Controllers\API\User\CreatureReportController as UserCreatureReportController;
use App\Http\Controllers\API\User\BiteReportController as UserBiteReportController;
use App\Http\Controllers\API\User\DonationController as UserDonationController;
use App\Http\Controllers\API\User\ContactMessageController as UserContactMessageController;
use App\Http\Controllers\API\User\NotificationController as UserNotificationController;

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
use App\Http\Controllers\API\Admin\ProductCategoryController as AdminProductCategoryController;



/*
|--------------------------------------------------------------------------
| User API Routes
|--------------------------------------------------------------------------
*/

Route::prefix('user')->group(function () {

    // Public Authentication Routes

    Route::post('/register', [
        UserAuthController::class,
        'register'
    ]);

    Route::post('/login', [
        UserAuthController::class,
        'login'
    ]);


    /*
    |--------------------------------------------------------------------------
    | Public Species Categories Routes
    |--------------------------------------------------------------------------
    */

    Route::prefix('species-categories')->group(function () {

        Route::get('/', [
            UserSpeciesCategoryController::class,
            'index'
        ]);

        Route::get('/options', [
            UserSpeciesCategoryController::class,
            'options'
        ]);

        Route::get('/{slug}', [
            UserSpeciesCategoryController::class,
            'show'
        ]);

    });

    /*
|--------------------------------------------------------------------------
| Public Species Routes
|--------------------------------------------------------------------------
*/

    Route::prefix('species')->group(function () {

        Route::get('/', [
            UserSpeciesController::class,
            'index'
        ]);

        Route::get('/danger-levels', [
            UserSpeciesController::class,
            'dangerLevels'
        ]);

        Route::get('/{slug}', [
            UserSpeciesController::class,
            'show'
        ]);

    });

    /*
    |--------------------------------------------------------------------------
    | Public Species Articles Routes
    |--------------------------------------------------------------------------
    */

    Route::prefix('species-articles')->group(function () {

        Route::get('/', [
            UserSpeciesArticleController::class,
            'index'
        ]);

        Route::get('/{slug}/related', [
            UserSpeciesArticleController::class,
            'related'
        ]);

        Route::get('/{slug}', [
            UserSpeciesArticleController::class,
            'show'
        ]);

    });




    /*
    |--------------------------------------------------------------------------
    | Protected User Routes
    |--------------------------------------------------------------------------
    */

    Route::middleware(['auth:sanctum', 'user'])->group(function () {

        // Authentication Routes

        Route::post('/logout', [
            UserAuthController::class,
            'logout'
        ]);


        // Profile Routes

        Route::prefix('profile')->group(function () {

            Route::get('/', [
                UserProfileController::class,
                'show'
            ]);

            Route::patch('/', [
                UserProfileController::class,
                'update'
            ]);

            Route::patch('/password', [
                UserProfileController::class,
                'changePassword'
            ]);

        });

        /*
|--------------------------------------------------------------------------
| User Creature Reports Routes
|--------------------------------------------------------------------------
*/

        Route::prefix('creature-reports')->group(function () {

            Route::get('/', [
                UserCreatureReportController::class,
                'index'
            ]);

            Route::get('/statistics', [
                UserCreatureReportController::class,
                'statistics'
            ]);

            Route::post('/', [
                UserCreatureReportController::class,
                'store'
            ]);

            Route::get('/{id}', [
                UserCreatureReportController::class,
                'show'
            ])->whereNumber('id');

        });

        /*
    |--------------------------------------------------------------------------
    | User Bite Reports Routes
    |--------------------------------------------------------------------------
    */

        Route::prefix('bite-reports')->group(function () {

            Route::get('/', [
                UserBiteReportController::class,
                'index'
            ]);

            Route::get('/statistics', [
                UserBiteReportController::class,
                'statistics'
            ]);

            Route::post('/', [
                UserBiteReportController::class,
                'store'
            ]);

            Route::get('/{id}', [
                UserBiteReportController::class,
                'show'
            ])->whereNumber('id');

        });

        /*
    |--------------------------------------------------------------------------
    | User Donations Routes
    |--------------------------------------------------------------------------
    */

        Route::prefix('donations')->group(function () {

            Route::get('/', [
                UserDonationController::class,
                'index'
            ]);

            Route::get('/statistics', [
                UserDonationController::class,
                'statistics'
            ]);

            Route::get('/payment-methods', [
                UserDonationController::class,
                'paymentMethods'
            ]);

            Route::get('/{id}', [
                UserDonationController::class,
                'show'
            ])->whereNumber('id');

        });

        /*
|--------------------------------------------------------------------------
| User Contact Messages Routes
|--------------------------------------------------------------------------
*/

        Route::prefix('contact-messages')->group(function () {

            Route::get('/', [
                UserContactMessageController::class,
                'index'
            ]);

            Route::get('/statistics', [
                UserContactMessageController::class,
                'statistics'
            ]);

            Route::post('/', [
                UserContactMessageController::class,
                'store'
            ]);

            Route::get('/{id}', [
                UserContactMessageController::class,
                'show'
            ])->whereNumber('id');

        });


        /*
        |--------------------------------------------------------------------------
        | User Notifications Routes
        |--------------------------------------------------------------------------
        */

        Route::prefix('notifications')->group(function () {

            Route::get('/', [
                UserNotificationController::class,
                'index'
            ]);

            Route::get('/latest', [
                UserNotificationController::class,
                'latest'
            ]);

            Route::get('/unread-count', [
                UserNotificationController::class,
                'unreadCount'
            ]);

            Route::patch('/mark-all-as-read', [
                UserNotificationController::class,
                'markAllAsRead'
            ]);

            Route::delete('/clear-read', [
                UserNotificationController::class,
                'clearRead'
            ]);

            Route::get('/{id}', [
                UserNotificationController::class,
                'show'
            ])->whereNumber('id');

            Route::patch('/{id}/read', [
                UserNotificationController::class,
                'markAsRead'
            ])->whereNumber('id');

            Route::patch('/{id}/unread', [
                UserNotificationController::class,
                'markAsUnread'
            ])->whereNumber('id');

            Route::delete('/{id}', [
                UserNotificationController::class,
                'destroy'
            ])->whereNumber('id');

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


        /*
        |--------------------------------------------------------------------------
        | Admin Product Categories Routes
        |--------------------------------------------------------------------------
        */

        Route::prefix('product-categories')->group(function () {

            Route::get('/', [
                AdminProductCategoryController::class,
                'index'
            ]);

            Route::get('/statistics', [
                AdminProductCategoryController::class,
                'statistics'
            ]);

            Route::get('/options', [
                AdminProductCategoryController::class,
                'options'
            ]);

            Route::post('/', [
                AdminProductCategoryController::class,
                'store'
            ]);

            Route::get('/{id}', [
                AdminProductCategoryController::class,
                'show'
            ])->whereNumber('id');

            Route::patch('/{id}', [
                AdminProductCategoryController::class,
                'update'
            ])->whereNumber('id');

            Route::patch('/{id}/status', [
                AdminProductCategoryController::class,
                'updateStatus'
            ])->whereNumber('id');

            Route::delete('/{id}', [
                AdminProductCategoryController::class,
                'destroy'
            ])->whereNumber('id');

        });

    });

});
