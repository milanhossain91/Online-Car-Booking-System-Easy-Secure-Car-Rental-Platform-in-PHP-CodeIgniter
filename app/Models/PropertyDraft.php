<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PropertyDraft extends Model
{
    use HasFactory;

    protected $table = 'property_drafts';

    protected $guarded = [];


    // ===============================
    // 🔹 RELATIONSHIPS
    // ===============================

    /**
     * Get all photos for this draft
     */
    public function photos()
    {
        return $this->hasMany(PropertyDraftPhoto::class, 'property_draft_id');
    }

    /**
     * Get featured photo (cover == 1)
     */
    public function coverPhoto()
    {
        return $this->hasOne(PropertyDraftPhoto::class, 'property_draft_id')
                    ->where('cover', 1);
    }

    /**
     * Get featured photo (cover == 1)
     */
    public function country()
    {
        return $this->hasOne(Country::class, 'id', 'country_id');
    }

    public function locations()
    {
        return $this->belongsTo(PropertyLocation::class, 'location_id', 'id');
    }


    /**
     * Get all amenities
     */
    public function amenities()
    {
        return $this->hasMany(PropertyDraftAmenity::class, 'property_draft_id');
    }

    public function room_types()
    {
        return $this->hasMany(PropertyDraftRoomType::class, 'property_draft_id');
    }

    public function transports()
    {
        return $this->hasMany(PropertyDraftTransport::class, 'property_draft_id');
    }

    /**
     * Get actual amenity data if you have an Amenity model
     */
    public function amenityDetails()
    {
        return $this->hasManyThrough(
            AmenityAndFacility::class,
            PropertyDraftAmenity::class,
            'property_draft_id',       // FK in PropertyDraftAmenity
            'id',                      // PK in Amenity table
            'id',                      // PK in PropertyDraft
            'amenity_and_facility_id'  // FK in PropertyDraftAmenity
        );
    }
}
