<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Models\SaleReturn;


class SaleReturnProduct extends Model
{
    // protected $fillable = [
    //     'sale_id', 'product_id', 'product_name', 'quantity', 'price',
    //     'discount_percent', 'total'
    // ];

    protected $guarded = [];

    public function saleReturn()
    {
        return $this->belongsTo(SaleReturn::class);
    }
    public function products()
    {
        return $this->hasOne(Product::class, 'id', 'product_id');
    }
}
