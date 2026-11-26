<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CreatureReport extends Model
{
    protected $fillable = [
        'user_id',
        'creature_type',
        'governorate',
        'area',
        'landmark',
        'description',
        'image',
        'quantity',
        'status',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}