<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;


class PropertyAmenity extends Model
{
    use SoftDeletes, HasFactory;
    protected $table = 'property_amenities';


    protected $guarded = [];
    
    public function amenitiesfacities()
    {
        return $this->belongsTo(
            AmenityAndFacility::class,
            'amenity_and_facility_id',
            'id'
        );
    }
    
}
