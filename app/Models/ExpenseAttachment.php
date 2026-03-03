<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ExpenseAttachment extends Model
{
    protected $fillable = ['expense_id', 'file'];

    public function expense()
    {
        return $this->belongsTo(Expense::class);
    }

    public function expenseHeadName()
    {
        if ($this->expense) {
            return $this->expense->expenseHead->name;
        } else {
            return null;
        }
    }
}
