<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Article extends Model
{
    protected $fillable = [
        'slug',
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

    protected static function booted(): void
    {
        static::creating(function (Article $article) {
            $article->slug ??= static::makeSlug($article->title);
        });
    }

    public static function makeSlug(string $title): string
    {
        $base = Str::slug(Str::limit($title, 80, '')) ?: 'berita';

        // 'search' would collide with the /api/articles/search route.
        if ($base === 'search') {
            $base = 'search-berita';
        }

        $slug = $base;
        $suffix = 2;

        while (static::where('slug', $slug)->exists()) {
            $slug = $base.'-'.$suffix++;
        }

        return $slug;
    }

    public function galleries(): HasMany
    {
        return $this->hasMany(ArticleGallery::class)->orderBy('sort_order');
    }

    public function comments(): HasMany
    {
        return $this->hasMany(Comment::class)->latest();
    }
}