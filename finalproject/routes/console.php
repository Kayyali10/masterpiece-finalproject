<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Recover abandoned store reservations and accepted refunds after a lost HTTP response.
\Illuminate\Support\Facades\Schedule::call(function () {
    if (!\Illuminate\Support\Facades\Schema::hasColumn('payment_attempts', 'refund_status')) {
        return;
    }
    $store = app(\App\Services\Payments\StorePaymentService::class);
    \App\Models\PaymentAttempt::whereNotNull('payment_id')->whereNull('donation_id')
        ->where('provider', 'stripe')->where(function ($query) {
            $query->where(fn ($q) => $q->where('status', 'pending')->where('expires_at', '<', now()))
                ->orWhere('refund_status', 'pending');
        })->chunkById(50, function ($attempts) use ($store) {
            foreach ($attempts as $attempt) {
                try {
                    if ($attempt->refund_status === 'pending') {
                        $store->syncRefund($attempt, $attempt->refund_requested_at !== null);
                    } else {
                        $store->recoverExpired($attempt);
                    }
                } catch (\Throwable $error) {
                    report($error);
                }
            }
        });
})->name('store-stripe-reconciliation')->everyFiveMinutes()->withoutOverlapping();
