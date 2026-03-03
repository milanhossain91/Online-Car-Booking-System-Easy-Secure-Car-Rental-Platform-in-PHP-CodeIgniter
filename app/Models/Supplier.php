<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Notifications\Notifiable;
use Cviebrock\EloquentSluggable\Sluggable;
use Illuminate\Database\Eloquent\SoftDeletes;

class Supplier extends Model
{
    use HasFactory, SoftDeletes;
    // Notifiable;

    // protected $fillable = ['name', 'slug', 'address', 'mobile', 'company_name', 'email', 'status'];
    protected $guarded = [];


    // public function sluggable(): array
    // {
    //     return [
    //         'slug' => [
    //             'source' => 'name',
    //         ],
    //     ];
    // }

    public function purchases()
    {
        return $this->hasMany(Purchases::class, 'supplier_id');
    }

    public function purchaseTotal()
    {
        $total = 0;
        if (isset($this->purchases)) {
            $total = $this->purchases->sum('totalamount');
        }
        return $total;
    }

    public function purTotalDiscount()
    {
        $totalDiscount = $this->purchases->sum('discount');
        return $totalDiscount > 0 ? $totalDiscount : 0;
    }

    public function purchaseTotalPaid()
    {
        $totalPaid = 0;
        if ($this->purchases) {
            $totalPaid = $this->purchases->sum('paidamount');
        }
        return $totalPaid;
    }

    // Get the supplier due
    public function purchaseTotalDue()
    {
        $due = 0;
        if (isset($this->purchases)) {
            $due = $this->purchases->sum('dueamount');
        }
        return $due;
    }

    public function files()
    {
        return $this->hasMany(SupplierFile::class);
    }

    // protected $guard = [];
    public function supplierBalance()
    {
        return $this->hasMany(SupplierBalance::class, 'supplier_id', 'id');
    }
}
