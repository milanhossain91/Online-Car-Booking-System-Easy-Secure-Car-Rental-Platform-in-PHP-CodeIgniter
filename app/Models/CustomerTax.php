<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class CustomerTax extends Model
{
    use SoftDeletes, HasFactory;

    // protected $fillable = ['customer_id', 'name', 'percent'];
    protected $guarded = [];


    public function customer()
    {
        return $this->belongsTo(Customer::class);
    }
}
