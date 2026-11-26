<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SpeciesArticleSection extends Model
{
    protected $fillable = [
        'article_id',
        'title',
        'content',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'sort_order' => 'integer',
        ];
    }

    public function article()
    {
        return $this->belongsTo(
            SpeciesArticle::class,
            'article_id'
        );
    }
}