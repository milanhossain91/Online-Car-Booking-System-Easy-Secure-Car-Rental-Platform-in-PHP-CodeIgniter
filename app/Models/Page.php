<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Page extends Model
{
    protected $fillable = [
        'slug',
        'title',
        'content',
        'custom_class',
        'script',
        'feature_image',
        'category_id',
        'tags',
        'status',
        'meta_title',
        'meta_description',
        'meta_keyword',
    ];

    protected $casts = [
        'tags' => 'array', // JSON tags automatically cast to array
    ];

    public function category()
    {
        return $this->belongsTo(BlogCategory::class, 'category_id');
    }
}
