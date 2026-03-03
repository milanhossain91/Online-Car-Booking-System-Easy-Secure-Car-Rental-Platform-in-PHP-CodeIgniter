<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class ProductVariation extends Model
{
    use SoftDeletes;
    // protected $fillable = [
    //     'product_id', 'name', 'attributes', 'item_number', 'is_ecommerce_item', 'variation_id'
    // ];
    protected $guarded = [];

    public function product()
    {
        return $this->belongsTo(Product::class);
    }
}
