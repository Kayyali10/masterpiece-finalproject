<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Notification extends Model
{
    public const TYPE_NEW_USER = 'new_user';
    public const TYPE_CREATURE_REPORT = 'creature_report';
    public const TYPE_BITE_REPORT = 'bite_report';
    public const TYPE_DONATION = 'donation';
    public const TYPE_CONTACT_MESSAGE = 'contact_message';
    public const TYPE_SYSTEM = 'system';

    public const TYPE_ORDER = 'order';

    public const TYPES = [
        self::TYPE_NEW_USER,
        self::TYPE_CREATURE_REPORT,
        self::TYPE_BITE_REPORT,
        self::TYPE_DONATION,
        self::TYPE_CONTACT_MESSAGE,
        self::TYPE_SYSTEM,
        self::TYPE_ORDER,
    ];

    protected $fillable = [
        'user_id',
        'admin_id',
        'title',
        'message',
        'type',
        'is_read',
    ];

    protected $attributes = [
        'is_read' => false,
    ];

    protected function casts(): array
    {
        return [
            'is_read' => 'boolean',
        ];
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function admin()
    {
        return $this->belongsTo(Admin::class);
    }
}
