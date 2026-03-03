<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class ProductPrice extends Model
{
    use SoftDeletes;
    // protected $fillable = [
    //     'product_id', 'cost_price_without_tax', 'selling_price', 'trade_price', 'vat', 
    //     'wholesale', 'wholesale_type', 'promo_price', 'promo_start_date', 'promo_end_date',
    //     'disable_from_price_rules', 'allow_price_override_regardless_of_permissions', 
    //     'prices_include_tax', 'only_allow_items_to_be_sold_in_whole_numbers', 
    //     'change_cost_price_during_sale', 'override_default_commission', 'override_default_tax'
    // ];
    protected $guarded = [];

    public function product()
    {
        return $this->belongsTo(Product::class);
    }
    public function ecomPackName()
    {
        return $this->hasOne(EcomPackName::class, 'id', 'ecom_pack_name_id');
    }
}
