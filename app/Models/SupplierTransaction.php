<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SupplierTransaction extends Model
{
    use HasFactory;

    protected $guarded = [];
    protected $table = 'supplier_transactions';

    public function purchase()
    {
        return $this->hasOne(Purchase::class, 'purchase_id');
    }

    public function purchaseReturn()
    {
        return $this->hasOne(PurchaseReturn::class, 'purchase_return_id');
    }

    public function supplier()
    {
        return $this->hasOne(Supplier::class, 'supplier_id');
    }
}
