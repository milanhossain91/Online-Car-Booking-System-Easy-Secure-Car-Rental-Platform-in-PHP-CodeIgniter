<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Continent extends Model
{
    protected $fillable = [
        'name',
        'image_path',
    ];

    // Relationship with countries
    public function countries()
    {
        return $this->hasMany(Country::class);
    }
}