<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Payment extends Model
{
    // Payment Statuses
    public const STATUS_PENDING = 'pending';

    public const STATUS_PAID = 'paid';

    public const STATUS_FAILED = 'failed';

    public const STATUS_CANCELLED = 'cancelled';

    public const STATUS_REFUNDED = 'refunded';


    public const STATUSES = [
        self::STATUS_PENDING,
        self::STATUS_PAID,
        self::STATUS_FAILED,
        self::STATUS_CANCELLED,
        self::STATUS_REFUNDED,
    ];


    // Payment Methods
    public const METHOD_CASH_ON_DELIVERY = 'cash_on_delivery';

    public const METHOD_ONLINE_PAYMENT = 'online_payment';


    public const METHODS = [
        self::METHOD_CASH_ON_DELIVERY,
        self::METHOD_ONLINE_PAYMENT,
    ];


    protected $fillable = [
        'order_id',
        'amount',
        'currency',
        'payment_method',
        'transaction_reference',
        'payment_status',
        'paid_at',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'paid_at' => 'datetime',
        ];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function paymentAttempts(): HasMany
{
    return $this->hasMany(PaymentAttempt::class);
}
}
