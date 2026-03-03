<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class BestDeal extends Model
{
    use HasFactory;
    // protected $table = 'best_deal';
    public function seo()
    {
        return $this->morphOne(Seo::class, 'object', 'object_model', 'object_id');
    }

}
