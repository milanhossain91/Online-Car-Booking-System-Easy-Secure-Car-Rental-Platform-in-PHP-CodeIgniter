<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Faq extends Model
{
    protected $fillable = ['title', 'description'];

    public function details()
    {
        return $this->hasMany(FaqDetail::class);
    }
    public function seo()
    {
        return $this->morphOne(Seo::class, 'object', 'object_model', 'object_id');
    }
}

