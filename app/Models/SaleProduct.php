<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Models\Sales;


class SaleProduct extends Model
{
    // protected $fillable = [
    //     'sale_id', 'product_id', 'product_name', 'quantity', 'price',
    //     'discount_percent', 'total'
    // ];

    protected $guarded = [];

    public function sale()
    {
        return $this->belongsTo(Sales::class);
    }
    public function products()
    {
        return $this->hasOne(Product::class, 'id', 'product_id');
    }
}
