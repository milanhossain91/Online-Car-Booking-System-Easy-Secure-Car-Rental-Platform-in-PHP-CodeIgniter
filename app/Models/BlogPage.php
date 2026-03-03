<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BlogPage extends Model
{
    protected $fillable = [
        'title',
        'description',
        'details',
    ];

    protected $casts = [
        'details' => 'array',
    ];

    public function seo()
    {
        return $this->morphOne(Seo::class, 'object', 'object_model', 'object_id');
    }
    public function translations()
    {
        return $this->hasMany(BlogPageTranslation::class);
    }
     public function setTranslation(int $languageId, array $data): BlogPageTranslation
    {
        return $this->translations()->updateOrCreate(
            ['language_id' => $languageId],
            $data
        );
    }
}
