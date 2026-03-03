<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class PropertyBookingAmount extends Model
{
    use HasFactory;

    protected $table = 'property_bookings_amount';

    protected $fillable = [
        'user_id',
        'item_total',
        'taxes',
        'discount',
        'service_fee',
        'total_payable',
        'status',
    ];

    public function guest()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function property_bookings()
    {
        return $this->hasMany(PropertyBooking::class, 'property_bookings_amount_id');
    }

}
