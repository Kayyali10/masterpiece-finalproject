<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PaymentAttempt extends Model
{
    // Attempt Statuses
    public const STATUS_PENDING = 'pending';
    public const STATUS_PAID = 'paid';
    public const STATUS_FAILED = 'failed';
    public const STATUS_CANCELLED = 'cancelled';
    public const STATUS_EXPIRED = 'expired';
    public const STATUS_REFUNDED = 'refunded';

    public const STATUSES = [
        self::STATUS_PENDING,
        self::STATUS_PAID,
        self::STATUS_FAILED,
        self::STATUS_CANCELLED,
        self::STATUS_EXPIRED,
        self::STATUS_REFUNDED,
    ];

    public const PROVIDER_STRIPE = 'stripe';

    protected $fillable = [
        'payment_id',
        'donation_id',
        'provider',
        'amount_minor',
        'currency',
        'status',
        'idempotency_key',
        'stripe_checkout_session_id',
        'stripe_payment_intent_id',
        'expires_at',
        'paid_at',
        'failure_code',
        'refund_idempotency_key', 'stripe_refund_id', 'refund_amount_minor',
        'refund_currency', 'refund_status', 'refund_requested_at', 'refunded_at',
    ];

    protected $hidden = [
        'refund_idempotency_key',
        'idempotency_key',
    ];

    protected function casts(): array
    {
        return [
            'amount_minor' => 'integer',
            'expires_at' => 'datetime',
            'refund_amount_minor' => 'integer',
            'refund_requested_at' => 'datetime',
            'refunded_at' => 'datetime',
            'paid_at' => 'datetime',
        ];
    }

    public function payment(): BelongsTo
    {
        return $this->belongsTo(Payment::class);
    }

    public function donation(): BelongsTo
    {
        return $this->belongsTo(Donation::class);
    }
}