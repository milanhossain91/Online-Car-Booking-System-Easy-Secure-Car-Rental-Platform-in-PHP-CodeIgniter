<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Subcategory extends Model
{
    use HasFactory;

    protected $fillable = ['name', 'status', 'short_order','category_id'];

    protected $guard = [];

    public function category()
    {
        return $this->belongsTo(Category::class);
    }
}
