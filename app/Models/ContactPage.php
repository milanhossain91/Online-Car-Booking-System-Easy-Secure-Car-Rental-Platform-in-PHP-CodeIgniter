<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ContactPage extends Model
{
    use HasFactory;

    protected $fillable = [
        'title',
        'description',
        'call_available_time',
        'call_phone_number',
        'email_message',
        'email_address',
        'visit_message',
        'visit_address'
    ];

    public function faqs()
    {
        return $this->hasMany(ContactPageFaq::class);
    }
     public function seo()
    {
        return $this->morphOne(Seo::class, 'object', 'object_model', 'object_id');
    }
}
