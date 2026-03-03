<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AboutSection extends Model
{
    protected $fillable = ['page_id', 'name', 'order', 'status','image'];

    protected $casts = [
        'status' => 'boolean',
    ];

    public function page()
    {
        return $this->belongsTo(AboutPage::class, 'page_id');
    }

    public function details()
    {
        return $this->hasMany(AboutSectionDetail::class, 'section_id')->orderBy('order');
    }
}
