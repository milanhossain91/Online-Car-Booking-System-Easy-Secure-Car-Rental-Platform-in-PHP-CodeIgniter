<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PropertyDraftPhoto extends Model
{
    use  HasFactory;
    protected $table = 'property_draft_photos';


    protected $guarded = [];
}
