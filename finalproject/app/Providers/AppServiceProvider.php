<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;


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
        
        if ($this->app->environment('production')) {
            config(['app.debug' => false]);
        }

RateLimiter::for('species-identification', function (Request $request) {
    $key = 'user:'.$request->user()->id;

    $response = function (Request $request, array $headers) {
        return response()->json([
            'success' => false,
            'message' => 'لقد تجاوزت الحد المسموح لتحليل الصور، يرجى المحاولة لاحقًا.'
        ], 429, $headers);
    };

    return [
        Limit::perMinute(3)
            ->by('minute:'.$key)
            ->response($response),

        Limit::perDay(20)
            ->by('day:'.$key)
            ->response($response)
    ];
});



RateLimiter::for('chatbot', function (Request $request) {
    $key = 'user:'.$request->user()->id;

    $response = function (Request $request, array $headers) {
        return response()->json([
            'success' => false,
            'message' => config('chatbot.messages.rate_limit')
        ], 429, $headers);
    };

    return [
        Limit::perMinute(config('chatbot.limits.per_minute'))
            ->by('minute:'.$key)
            ->response($response),

        Limit::perDay(config('chatbot.limits.per_day'))
            ->by('day:'.$key)
            ->response($response)
    ];
});


    }
}
