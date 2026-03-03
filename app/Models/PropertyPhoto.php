<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;


class PropertyPhoto extends Model
{
    use SoftDeletes, HasFactory;
    protected $table = 'property_photos';


    protected $guarded = [];
}
