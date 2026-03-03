<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PropertyDraftRoomPhoto extends Model
{
    protected $fillable = [
        'property_draft_room_type_id',
        'path',
        'cover',
    ];

    public function room()
    {
        return $this->belongsTo(PropertyDraftRoomType::class, 'property_draft_room_type_id');
    }
}
