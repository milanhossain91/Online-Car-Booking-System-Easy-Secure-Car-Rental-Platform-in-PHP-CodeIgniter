<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Language extends Model
{
    use HasFactory;

    protected $table = 'languages';

    protected $guarded = [];

    // protected $fillable = [
    //     'code',
    //     'name',
    //     'native_name',
    //     'is_rtl',
    //     'is_active',
    // ];

    protected $casts = [
        'is_rtl' => 'boolean',
        'is_active' => 'boolean',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    public static function getActiveLanguages()
    {
        return self::query()
            ->select(['id', 'code', 'name', 'native_name', 'is_rtl'])
            ->where('is_active', 1)
            ->orderBy('name')
            ->get();
    }
}
