<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('payment_attempts', function (Blueprint $table) {
            $table->string('refund_idempotency_key', 100)->nullable()->unique();
            $table->string('stripe_refund_id')->nullable()->unique();
            $table->unsignedBigInteger('refund_amount_minor')->nullable();
            $table->string('refund_currency', 3)->nullable();
            $table->string('refund_status', 30)->nullable();
            $table->timestamp('refund_requested_at')->nullable();
            $table->timestamp('refunded_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('payment_attempts', function (Blueprint $table) {
            $table->dropUnique(['refund_idempotency_key']);
            $table->dropUnique(['stripe_refund_id']);
        });
        Schema::table('payment_attempts', function (Blueprint $table) {
            $table->dropColumn(['refund_idempotency_key', 'stripe_refund_id', 'refund_amount_minor',
                'refund_currency', 'refund_status', 'refund_requested_at', 'refunded_at']);
        });
    }
};
