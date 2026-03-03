<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PropertyLocation extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'city_id',
        'country_id',
        'image',
        'details',
        'meta_title',
        'meta_description'
    ];

    // Correct Relationship
    public function city()
    {
        return $this->belongsTo(City::class, 'city_id');
    }

    // Correct Relationship
    public function country()
    {
        return $this->belongsTo(Country::class, 'country_id');
    }
}
