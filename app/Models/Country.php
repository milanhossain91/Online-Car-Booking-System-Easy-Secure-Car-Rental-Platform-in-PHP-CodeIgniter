<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Country extends Model
{
    use SoftDeletes, HasFactory;
    protected $table = 'countries';


    protected $guarded = [];




    public function cities()
    {
        return $this->hasMany(City::class, 'country_id', 'id');
    }
    
    public function continent()
    {
        return $this->belongsTo(Continent::class);
    }
	
	public function locations()
    {
        return $this->hasMany(PropertyLocation::class, 'country_id');
    }
}
