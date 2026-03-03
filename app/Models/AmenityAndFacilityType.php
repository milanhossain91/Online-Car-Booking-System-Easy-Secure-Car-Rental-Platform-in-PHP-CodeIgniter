<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class AmenityAndFacilityType extends Model
{
    use SoftDeletes, HasFactory;
    protected $table = 'amenity_and_facility_types';


    protected $guarded = [];

    public function amenitiesAndFacilities()
    {

        return $this->hasMany(AmenityAndFacility::class, 'amenity_and_facility_type_id', 'id');
    }
}
