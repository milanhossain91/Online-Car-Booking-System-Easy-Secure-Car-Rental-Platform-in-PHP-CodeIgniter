<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Host extends Model
{
    use SoftDeletes, HasFactory;

    // Define the table associated with the model
    protected $table = 'hosts';

    // Define the fillable fields for mass assignment
    protected $fillable = [
        'user_id',
        'company_name',
        'business_address',
        'address',
        'city',
        'country',
        'post_code',
        'website',
        'photo_path',
        'verified_at',
        'verified_by',
        'verify_status',
        'deleted_by',
    ];

    // Define the guarded fields (none for now)
    protected $guarded = [];

    // Cast dates to proper format
    protected $dates = ['verified_at', 'deleted_at'];

    // Eloquent relationship to User (one-to-one)
    public function user()
    {
        return $this->hasOne(User::class, 'id', 'user_id');
    }
    public function properties()
    {
        return $this->hasMany(Property::class, 'created_by', 'user_id');
    }

    // Eloquent relationship to City (one-to-one or many-to-one)
    public function city()
    {
        return $this->belongsTo(City::class);
    }

    // Eloquent relationship to Country (one-to-one or many-to-one)
    // Change this:
	public function country()
	{
		return $this->belongsTo(Country::class);
	}

	// To this:
	public function countryData()
	{
		return $this->belongsTo(Country::class, 'country', 'id');
	}

    // Eloquent relationship for soft deletes (automatically manages deleted_at column)
    public function scopeNotDeleted($query)
    {
        return $query->whereNull('deleted_at');
    }

    /**
     * Get the photo URL for the Host
     * 
     * @return string
     */
    public function getPhotoUrlAttribute()
    {
        return $this->photo_path ? asset('storage/' . $this->photo_path) : null;
    }

    /**
     * Accessor for full address (example combining city, country)
     * 
     * @return string
     */
    public function getFullAddressAttribute()
    {
        return $this->address . ', ' . $this->city . ', ' . $this->country . ' ' . $this->post_code;
    }
}
