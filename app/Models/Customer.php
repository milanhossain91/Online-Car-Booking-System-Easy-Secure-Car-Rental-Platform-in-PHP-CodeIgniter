<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Notifications\Notifiable;
use Cviebrock\EloquentSluggable\Sluggable;
use Illuminate\Database\Eloquent\SoftDeletes;


class Customer extends Model
{
    use SoftDeletes, HasFactory;
    // Notifiable;

    // protected $fillable = ['name', 'slug', 'address', 'mobile', 'company_name', 'email', 'status'];
    protected $guarded = [];

    public function sluggable(): array
    {
        return [
            'slug' => [
                'source' => 'name',
            ],
        ];
    }

    public function sales()
    {
        return $this->hasMany(Sales::class, 'customer_id');
    }

    public function salesTotal()
    {
        $total = 0;
        if (isset($this->sales)) {
            $total = $this->sales->sum('totalamount');
        }
        return $total;
    }

    public function salesTotalDiscount()
    {
        $totalDiscount = $this->sales->sum('discount');
        return $totalDiscount > 0 ? $totalDiscount : 0;
    }

    public function salesTotalPaid()
    {
        $totalPaid = 0;
        if ($this->sales) {
            $totalPaid = $this->sales->sum('paidamount');
        }
        return $totalPaid;
    }

    // Get the supplier due
    public function salesTotalDue()
    {
        $due = 0;
        if (isset($this->sales)) {
            $due = $this->sales->sum('dueamount');
        }
        return $due;
    }
    public function taxes()
    {
        return $this->hasMany(CustomerTax::class);
    }

    public function files()
    {
        return $this->hasMany(CustomerFile::class);
    }

    public function mrrInfo()
    {
        return $this->hasOne(Mrr::class, 'id', 'mrr_id');
    }

    public function customerBalance()
    {
        return $this->hasMany(CustomerBalance::class, 'customer_id', 'id');
    }
}
