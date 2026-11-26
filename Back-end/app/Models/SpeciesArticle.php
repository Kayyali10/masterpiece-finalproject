<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SpeciesArticle extends Model
{
    protected $fillable = [
        'species_id',
        'title',
        'description',
    ];

    public function species()
    {
        return $this->belongsTo(Species::class);
    }

    public function sections()
    {
        return $this->hasMany(
            SpeciesArticleSection::class,
            'article_id'
        )
        ->orderBy('sort_order')
        ->orderBy('id');
    }
}