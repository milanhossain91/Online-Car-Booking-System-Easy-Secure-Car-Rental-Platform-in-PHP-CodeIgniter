<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class PackSize extends Model
{
    use SoftDeletes;
    // protected $fillable = [
    //     'product_id', 'name', 'quantity', 'tp', 'vat_percent', 'vat', 'selling_price', 'default_unit'
    // ];

    protected $guarded = [];

    public function product()
    {
        return $this->belongsTo(Product::class);
    }
}
