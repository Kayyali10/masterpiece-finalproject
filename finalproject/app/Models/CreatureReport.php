<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CreatureReport extends Model
{
    protected $fillable = [
        'user_id',
        'creature_type',
        'observed_at',
        'governorate',
        'area',
        'landmark',
        'latitude',
        'longitude',
        'description',
        'image',
        'quantity',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'observed_at' => 'datetime',
            'latitude' => 'decimal:7',
            'longitude' => 'decimal:7',
            'quantity' => 'integer',
        ];
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
