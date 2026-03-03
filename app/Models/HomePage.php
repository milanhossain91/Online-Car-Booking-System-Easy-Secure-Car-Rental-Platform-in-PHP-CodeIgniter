<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class HomePage extends Model
{
    use HasFactory;
    // Specify the table if it doesn't follow Laravel's plural convention
    protected $table = 'home_page';

    // Mass assignable fields
    protected $fillable = [
        'hero_title',
        'hero_image',
        'hero_description',
    ];

    public function children()
    {
        return $this->hasMany(HomePageChild::class);
    }
}
