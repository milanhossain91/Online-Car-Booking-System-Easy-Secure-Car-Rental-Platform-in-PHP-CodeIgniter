<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class HomePageChild extends Model
{
    use HasFactory;

    protected $table = 'home_page_childs';

    protected $fillable = [
        'hero_title',
        'hero_description',
        'language_id',
        'home_page_id', // assuming there's a foreign key to home_page
    ];

    public function homePage()
    {
        return $this->belongsTo(HomePage::class);
    }

    public function language()
    {
        return $this->belongsTo(Language::class);
    }
}
