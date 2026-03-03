<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class MrrTransaction extends Model
{
    use HasFactory;

    protected $guarded = [];

    protected $table = 'mrr_transactions';

    public function purchase()
    {
        return $this->hasOne(Purchase::class, 'id', 'purchase_id');
    }

    public function purchaseReturn()
    {
        return $this->hasOne(PurchaseReturn::class, 'id', 'purchase_return_id');
    }

    public function supplier()
    {
        return $this->hasOne(Supplier::class, 'supplier_id');
    }

    public function mrr()
    {
        return $this->hasOne(Mrr::class, 'mrr_id');
    }
}
