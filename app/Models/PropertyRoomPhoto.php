<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PropertyRoomPhoto extends Model
{
    protected $fillable = [
        'property_room_type_id',
        'path',
        'cover',
    ];

    public function room()
    {
        return $this->belongsTo(PropertyRoomType::class, 'property_room_type_id');
    }
}
