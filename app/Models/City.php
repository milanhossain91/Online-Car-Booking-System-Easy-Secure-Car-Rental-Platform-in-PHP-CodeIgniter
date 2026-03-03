<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;


class City extends Model
{
    use SoftDeletes, HasFactory;
    protected $table = 'cities';


    protected $guarded = [];



    public function country()
    {
        return $this->belongsTo(Country::class, 'country_id', 'id');
    }

    public function locations()
    {
        return $this->hasMany(PropertyLocation::class, 'city_id', 'id');
    }

}
