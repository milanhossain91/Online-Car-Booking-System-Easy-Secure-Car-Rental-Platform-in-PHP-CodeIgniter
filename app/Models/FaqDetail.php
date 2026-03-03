<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class FaqDetail extends Model
{
    protected $fillable = [
        'faq_id',
        'category_id',
        'question',
        'answer',
        'status'
    ];

    public function faq()
    {
        return $this->belongsTo(Faq::class);
    }
public function category()
{
    return $this->belongsTo(FaqCategory::class, 'category_id'); // 🔹 Correct
}
}
