<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AboutPage extends Model
{
protected $table = 'about_page';
    protected $fillable = ['id'];

    public function sections()
    {
        return $this->hasMany(AboutSection::class, 'page_id')->orderBy('order');
    }

    public function seo()
    {
        return $this->morphOne(Seo::class, 'object', 'object_model', 'object_id');
    }
}
