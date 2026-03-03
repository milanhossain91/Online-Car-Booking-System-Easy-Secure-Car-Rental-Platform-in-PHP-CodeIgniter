<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class BlogCategory extends Model
{
    use HasFactory;
    protected $table = 'blog_categories';

    // Mass assignable fields
    protected $fillable = ['name'];
    
    /**
     * A category has many blogs
     */
    public function blogs()
    {
        return $this->hasMany(Blog::class, 'category_id');
    }
}
