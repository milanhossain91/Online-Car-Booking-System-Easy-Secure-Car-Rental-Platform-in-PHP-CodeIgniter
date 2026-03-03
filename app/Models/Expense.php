<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Expense extends Model
{
    use HasFactory;

    // protected $fillable = ['expense_head_id', 'amount'];

    protected $guarded = [];

    public function expenseHead()
    {
        return $this->belongsTo(ExpenseHead::class);
    }

    public function expenseCategory()
    {
        return $this->hasOne(ExpenseCategory::class, 'id', 'category');
    }
    public function recipient()
    {
        return $this->hasOne(User::class, 'id', 'recipient_id');
    }
    public function approved()
    {
        return $this->hasOne(User::class, 'id', 'approved_by');
    }
    public function paymentMethod()
    {
        return $this->hasOne(PaymentMethod::class, 'id', 'payment_method_id');
    }
    public function removeCashFromRegisters()
    {
        return $this->hasOne(PaymentMethod::class, 'id', 'remove_cash_from_register');
    }
}
