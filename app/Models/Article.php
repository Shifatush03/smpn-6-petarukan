<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Article extends Model
{
    protected $fillable = [
        'category',
        'subbadge',
        'title',
        'author',
        'date_label',
        'read_time',
        'image',
        'caption',
        'tags',
        'body_html',
        'is_draft',
        'is_archived',
    ];

    protected $casts = [
        'tags' => 'array',
        'is_draft' => 'boolean',
        'is_archived' => 'boolean',
    ];

    public function galleries(): HasMany
    {
        return $this->hasMany(ArticleGallery::class)->orderBy('sort_order');
    }

    public function comments(): HasMany
    {
        return $this->hasMany(Comment::class)->latest();
    }
}