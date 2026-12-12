<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

class Notification extends Model
{
    use SoftDeletes;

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
            'read_at' => 'datetime',
        ];
    }

    public static function setReadState(Builder $owned, $id, bool $read): self
    {
        return DB::transaction(function () use ($owned, $id, $read) {
            $notification = $owned->lockForUpdate()->findOrFail($id);
            if ($notification->is_read !== $read) {
                $notification->is_read = $read;
                $notification->read_at = $read ? now() : null;
                $notification->save();
            }

            return $notification;
        });
    }

    public static function dismiss(Builder $owned, $id): void
    {
        DB::transaction(function () use ($owned, $id) {
            $notification = $owned->withTrashed()->lockForUpdate()->findOrFail($id);
            if (!$notification->trashed()) {
                abort_unless($notification->is_read, 409, 'Notification must be read before dismissal.');
                $notification->delete();
            }
        });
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
