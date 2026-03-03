<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class ProductLocation extends Model
{
    use SoftDeletes;
    // protected $fillable = [
    //     'product_id', 'location_at_store', 'reorder_level', 'replenish_level', 'hide_from_grid',
    //     'override_prices', 'override_default_tax'
    // ];

    protected $guarded = [];

    public function product()
    {
        return $this->belongsTo(Product::class);
    }
}
