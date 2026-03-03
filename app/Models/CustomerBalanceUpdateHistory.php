<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Notifications\Notifiable;
use Cviebrock\EloquentSluggable\Sluggable;
use Illuminate\Database\Eloquent\SoftDeletes;


class CustomerBalanceUpdateHistory extends Model
{
    use SoftDeletes, HasFactory;

    protected $table = 'customer_balance_update_histories';

    protected $guarded = [];
}
