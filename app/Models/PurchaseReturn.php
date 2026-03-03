<?php

namespace App\Models;

// use Cviebrock\EloquentSluggable\Sluggable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PurchaseReturn extends Model
{
    // Sluggable,
    use  HasFactory;
    protected $guarded = [];
    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    // protected $fillable = [
    //     'reason', 'slug', 'code', 'purchase_id', 'transaction_id', 'amount', 'date', 'note', 'status', 'created_by',
    // ];

    /**
     * Return the sluggable configuration array for this model.
     *
     * @return array
     */
    // public function sluggable(): array
    // {
    //     return [
    //         'slug' => [
    //             'source' => 'reason',
    //         ],
    //     ];
    // }

    /**
     * Get the purchase for this return.
     */
    // public function purchase()
    // {
    //     return $this->belongsTo(Purchase::class, 'purchase_id');
    // }
    public function purchaseReturnProducts()
    {
        return $this->hasMany(PurchaseReturnProduct::class, 'purchase_return_id');
    }
    public function stockBatches()
    {
        return $this->hasMany(StockBatch::class, 'purchase_return_id');
    }
    /**
     * Get the transaction for this return.
     */
    public function returnTransaction()
    {
        return $this->belongsTo(AccountTransaction::class, 'transaction_id');
    }

    /**
     * Get the user who had created this return.
     */
    public function user()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function mrr()
    {
        return $this->belongsTo(Mrr::class, 'mrr_id');
    }
    public function supplier()
    {
        return $this->belongsTo(Supplier::class, 'supplier_id');
    }
    public function paymentMethod()
    {
        return $this->hasOne(PaymentMethod::class, 'id', 'payment_method_id');
    }

    public function branch()
    {
        return $this->hasOne(Branch::class, 'id', 'branch_id');
    }
    public function suspendRequestUser()
    {
        return $this->belongsTo(User::class, 'suspend_request_by');
    }
}
