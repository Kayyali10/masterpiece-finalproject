<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BiteReport extends Model
{
    protected $fillable = [
        'user_id',
        'creature_type',
        'incident_date',
        'governorate',
        'area',
        'landmark',
        'latitude',
        'longitude',
        'description',
        'symptoms',
        'image',
        'received_medical_care',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'incident_date' => 'datetime',
            'latitude' => 'decimal:7',
            'longitude' => 'decimal:7',
            'received_medical_care' => 'boolean',
        ];
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
