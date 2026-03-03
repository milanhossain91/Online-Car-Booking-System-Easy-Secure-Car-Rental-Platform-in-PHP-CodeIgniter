<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CustomerTransaction extends Model
{
    use HasFactory;

    protected $guarded = [];
    protected $table = 'customer_transactions';

    public function sale()
    {
        return $this->hasOne(Sales::class, 'id', 'sale_id');
    }

    public function saleReturn()
    {
        return $this->hasOne(SaleReturn::class, 'id', 'sale_return_id');
    }

    public function customer()
    {
        return $this->hasOne(Customer::class, 'customer_id');
    }
}
