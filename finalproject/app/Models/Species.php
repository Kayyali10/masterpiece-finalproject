<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Species extends Model
{
    protected $fillable = [
        'name',
        'scientific_name',
        'category_id',
        'danger_level',
        'image',
        'slug',
        'is_published',
    ];

    protected function casts(): array
    {
        return [
            'is_published' => 'boolean',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(
            SpeciesCategory::class,
            'category_id'
        );
    }

    public function article(): HasOne
    {
        return $this->hasOne(
            SpeciesArticle::class
        );
    }
}
