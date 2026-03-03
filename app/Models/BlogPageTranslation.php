<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BlogPageTranslation extends Model
{
    protected $fillable = [
        'blog_page_id',
        'language_id',
        'title',
        'description',
        'details',
    ];

    protected $casts = [
        'details' => 'array',
    ];

    public function blogPage()
    {
        return $this->belongsTo(BlogPage::class);
    }

    public function language()
    {
        return $this->belongsTo(Language::class);
    }
}
