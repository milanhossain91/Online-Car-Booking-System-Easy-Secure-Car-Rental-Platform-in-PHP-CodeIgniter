<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class PropertyDraftRoomType extends Model
{
    // use SoftDeletes;

    protected $fillable = [
        'property_draft_id',
        'room_type_id',
        'room_name',
        'description',
        'total_rooms',
        'max_adults',
        'max_children',
        'base_price_per_night',
        'offer_enable',
        'offer_price',
        'status',
    ];

    public function draft()
    {
        return $this->belongsTo(PropertyDraft::class, 'property_draft_id');
    }

    public function roomType()
    {
        return $this->belongsTo(RoomType::class);
    }

    public function photos()
    {
        return $this->hasMany(PropertyDraftRoomPhoto::class);
    }

    public function amenities()
    {
        return $this->belongsToMany(
            AmenityAndFacility::class,
            'property_draft_room_amenity',
            'property_draft_room_type_id',
            'amenity_and_facility_id'
        );
    }
}
