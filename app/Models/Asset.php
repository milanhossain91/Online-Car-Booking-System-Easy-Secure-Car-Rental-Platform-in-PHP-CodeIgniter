<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Asset extends Model
{
    use HasFactory;

    protected $fillable = ['name', 'details', 'purchase_date', 'price'];
    protected $dates = ['purchase_date']; // To treat 'purchase_date' as a Carbon instance

    protected $guard = [];
}
