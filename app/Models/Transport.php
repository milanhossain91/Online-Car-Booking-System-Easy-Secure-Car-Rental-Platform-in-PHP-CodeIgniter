<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Transport extends Model
{
    use HasFactory;

    // Table name (optional if it follows Laravel naming conventions)
    protected $table = 'transport';

    // Fillable fields for mass assignment
    protected $fillable = [
        'name',
        'status',
    ];

    // Optional: if using timestamps
    public $timestamps = true;
}
