<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Models\SaleProduct;

class Sales extends Model
{
    use HasFactory;
    protected $table = 'sales';

    // protected $fillable = ['customer_id','sale_date','note', 'subtotal','vattotal','totalamount', 'discount','paidamount','dueamount'];

    protected $guarded = [];
    protected $guard = [];


    public function saleProducts()
    {
        return $this->hasMany(SaleProduct::class, 'sale_id', 'id');
    }
    public function saleDetails()
    {
        return $this->hasMany(SaleDetail::class, 'sale_id', 'id');
    }

    public function paymentMethod()
    {
        return $this->hasOne(PaymentMethod::class, 'id', 'payment_method_id');
    }
    public function customer()
    {
        return $this->hasOne(Customer::class, 'id', 'customer_id');
    }
    public function soldUser()
    {
        return $this->hasOne(User::class, 'id', 'created_by');
    }

    public function branch()
    {
        return $this->hasOne(Branch::class, 'id', 'branch_id');
    }
    public function suspendRequestUser()
    {
        return $this->belongsTo(User::class, 'suspend_request_by');
    }
    public function verifiedUser()
    {
        return $this->belongsTo(User::class, 'verified_by');
    }
}
