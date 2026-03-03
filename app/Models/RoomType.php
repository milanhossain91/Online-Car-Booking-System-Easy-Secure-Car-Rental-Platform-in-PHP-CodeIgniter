<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class RoomType extends Model
{
    use HasFactory;

    // Table name (optional if Laravel default plural convention matches)
    protected $table = 'room_types';

    // Mass assignable fields
    protected $fillable = [
        'name',
        'status',
    ];

    // Casts (optional)
    protected $casts = [
        'status' => 'boolean',
    ];
}
