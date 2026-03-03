<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class AmenityAndFacility extends Model
{
    use SoftDeletes, HasFactory;
    protected $table = 'amenities_and_facilities';


    protected $guarded = [];
}
