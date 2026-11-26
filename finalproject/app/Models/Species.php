<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Species extends Model
{
    protected $fillable = [
        'name',
        'scientific_name',
        'category',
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

    public function article()
    {
        return $this->hasOne(SpeciesArticle::class);
    }
}