<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

// app/Models/AboutSectionDetail.php
class AboutSectionDetail extends Model
{
    protected $fillable = [
        'section_id', 'language_id', 'key', 'value', 'type', 'order', 'status'
    ];

    protected $casts = ['status' => 'boolean'];

    public function section()
    {
        return $this->belongsTo(AboutSection::class, 'section_id');
    }

    public function language()
    {
        return $this->belongsTo(Language::class);
    }
}
