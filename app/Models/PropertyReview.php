<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class PropertyReview extends Model
{
    use HasFactory,SoftDeletes;

    protected $fillable = [
        'property_id',
        'user_id',
        'rating',
        'review',
    ];

    // Relation with Property
    public function property()
    {
        return $this->belongsTo(Property::class);
    }

    // Relation with User
    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
