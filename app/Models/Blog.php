<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Blog extends Model
{
    use HasFactory;

    protected $fillable = [
        'title',
        'image',
        'bio',
        'content',
        'status',
        'category_id',
        'tags',
    ];

    protected $casts = [
        'bio'  => 'array',
        'tags' => 'array', // JSON → array of tag IDs
    ];

    public function category()
    {
        return $this->belongsTo(BlogCategory::class, 'category_id');
    }

    public function comments()
    {
        return $this->hasMany(Comment::class, 'blog_id');
    }

    public function seo()
    {
        return $this->morphOne(Seo::class, 'object', 'object_model', 'object_id');
    }

    /**
     * Virtual tags (JSON → real tag objects)
     */
    public function getTagListAttribute()
    {
        if (empty($this->tags)) {
            return [];
        }

        return BlogTag::whereIn('id', $this->tags)
            ->get(['id', 'name', 'slug']);
    }
}
