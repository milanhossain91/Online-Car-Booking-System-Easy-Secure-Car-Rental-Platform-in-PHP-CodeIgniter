<?php

namespace App\Models;

use App\Services\Booking\PricingService;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\FacadesLog ;

class Property extends Model
{
    use SoftDeletes, HasFactory;
    protected $table = 'properties';


    protected $guarded = [];

     // ===============================
    // 🔹 RELATIONSHIPS
    // ===============================

    /**
     * Get all photos for this draft
     */
    public function photos()
    {
        return $this->hasMany(PropertyPhoto::class, 'property_id');
    }

    /**
     * Get featured photo (cover == 1)
     */
    public function coverPhoto()
    {
        return $this->hasOne(PropertyPhoto::class, 'property_id')
                    ->where('cover', 1);
    }

    /**
     * Get featured photo (cover == 1)
     */
    public function country()
    {
        return $this->hasOne(Country::class, 'id', 'country_id');
    }

    public function locations()
    {
        return $this->belongsTo(PropertyLocation::class, 'location_id', 'id');
    }

    public function currency()
    {
        return $this->belongsTo(Currency::class, 'currency_id', 'id');
    }
    
    public function offers()
    {
        return $this->belongsTo(Offer::class, 'offer_id', 'id');
    }



    public function propertyType()
    {
        return $this->hasOne(PropertyType::class, 'id', 'property_type_id');
    }

    public function starRating()
    {
        return $this->hasOne(StarRating::class, 'id', 'star_rating_id');
    }

    public function reviews()
    {
        return $this->hasMany(PropertyReview::class, 'property_id');
    }

    public function room_types()
    {
        return $this->hasMany(PropertyRoomType::class, 'property_id');
    }

    public function transports()
    {
        return $this->hasMany(PropertyTransport::class, 'property_id');
    }

    // Average Rating Helper
    public function averageRating()
    {
        return $this->reviews()->avg('rating');
    }


    public function scopeWithAll($query)
    {
        return $query->with([
            'amenities',
            'photos',
            'country',
            'currency',
            'propertyType',
            'starRating',
            'room_types',
            'transports',
            'locations',
            'locations.country'
        ]);
    }





    /**
     * Get all amenities
     */
    public function amenities()
    {
        return $this->hasMany(PropertyAmenity::class, 'property_id');
    }
        public function bookings()
    {
        return $this->hasMany(PropertyBooking::class, 'property_id');
    }
        public function user()
    {
        return $this->belongsTo(User::class, 'created_by', 'id');
    }

    /**
     * Get actual amenity data if you have an Amenity model
     */
    public function amenityDetails()
    {
        return $this->hasManyThrough(
            AmenityAndFacility::class,
            PropertyAmenity::class,
            'property_id',       // FK in PropertyAmenity
            'id',                      // PK in Amenity table
            'id',                      // PK in Property
            'amenity_and_facility_id'  // FK in PropertyAmenity
        );
    }
    //     public function getDisplayBasePricePerNightAttribute()
    // {

    //     $currencyId = request()->header('X-Currency-Id');

    //     $currencyId = $currencyId ?? 1;
    //     $currency = Currency::find($currencyId);

    //     $base_price_per_night = $this->base_price_per_night;
    //     if ($currency) {
    //         $base_price_per_night *= $currency->rate;
    //     }

    //     return number_format($base_price_per_night, 2, '.', '');
    // }
    // public function getDisplayOfferPriceAttribute()
    // {

    //     $currencyId = request()->header('X-Currency-Id');
    //     $currencyId = $currencyId ?? 1;


    //     $currency = Currency::find($currencyId);

    //     $offer_price = $this->offer_price;
    //     if ($currency) {
    //         $offer_price *= $currency->rate;
    //     }

    //     return number_format($offer_price, 2, '.', '');
    // }

    public function getDisplayBasePricePerNightAttribute()
{
    $currencyId = request()->header('X-Currency-Id');
    $currencyId = $currencyId ?? 1;
    $currency = Currency::find($currencyId);

    $base_price_per_night = $this->base_price_per_night;

    if ($currency) {
        $rate = $this->getLiveRate($currency->short_name);
        $base_price_per_night *= $rate ?? $currency->rate; // fallback to DB rate
    }

    return number_format($base_price_per_night, 2, '.', '');
}

public function getDisplayOfferPriceAttribute()
{
    $currencyId = request()->header('X-Currency-Id');
    $currencyId = $currencyId ?? 1;
    $currency = Currency::find($currencyId);

    $offer_price = $this->offer_price;

    if ($currency) {
        $rate = $this->getLiveRate($currency->short_name);
        $offer_price *= $rate ?? $currency->rate; // fallback to DB rate
    }

    return number_format($offer_price, 2, '.', '');
}

    private function getLiveRate(string $currencyCode): ?float
    {
        try {
            $cacheKey = 'exchange_rate_' . strtoupper($currencyCode);

            if (Cache::has($cacheKey)) {
                return (float) Cache::get($cacheKey);
            }

            $apiKey = env('EXCHANGE_RATES_API_KEY');

            $response = Http::get("https://api.exchangeratesapi.io/v1/latest", [
                'access_key' => $apiKey,
                'base'       => 'USD',
                'symbols'    => strtoupper($currencyCode),
            ]);

            if ($response->status() === 429) {
                // Log::warning("[$currencyCode] Rate limit reached — falling back to DB");
                return null;
            }

            if ($response->successful()) {
                $rates = $response->json('rates');
                $rate = $rates[strtoupper($currencyCode)] ?? null;

                if ($rate) {
                    // Save to cache
                    Cache::put($cacheKey, (float) $rate, now()->addHours(8));

                    // ✅ Also update DB so it stays fresh as backup
                    Currency::where('short_name', $currencyCode)
                            ->update(['rate' => (float) $rate]);

                    // Log::info("[$currencyCode] Rate updated in cache & DB: {$rate}");
                    return (float) $rate;
                }
            }

        } catch (\Exception $e) {
            Log::error("[$currencyCode] Exception: " . $e->getMessage());
        }

        return null;
    }


    public function getHostIDAttribute()
    {
        $host = Host::find($this->created_by);
        return $host ? $host->id : null;
    }

public function getHasSpecialPricingAttribute(): bool
    {
        return PricingRule::where('property_id', $this->id)
                          ->where('is_active', 1)
                          ->exists();
    }

    public function getDisplayPriceLabelAttribute(): string
    {
        $rules = PricingRule::where('property_id', $this->id)
                            ->where('is_active', 1)
                            ->get();

        // Seasonal first — mirrors PricingService priority order
        foreach ($rules as $rule) {
            if ($rule->type === PricingRule::TYPE_SEASONAL && $rule->coversDate(\Carbon\Carbon::today())) {
                return 'seasonal';
            }
        }

        // Offer — only outside seasonal periods
        if ($this->offer_enable && $this->offer_price) {
            return 'offer';
        }

        // Weekend / weekday
        $isWeekend = in_array(now()->dayOfWeek, [\Carbon\Carbon::FRIDAY, \Carbon\Carbon::SATURDAY]);
        $type      = $isWeekend ? PricingRule::TYPE_WEEKEND : PricingRule::TYPE_WEEKDAY;

        foreach ($rules as $rule) {
            if ($rule->type === $type) {
                return $type;
            }
        }

        return 'base';
    }
    private function getRequestedCurrency(): ?Currency
    {
        $currencyId = request()->header('X-Currency-Id') ?? 1;
        return Currency::find($currencyId);
    }
    public function getDisplayPriceAttribute(): string
    {
        $resolved = app(PricingService::class)->displayPrice($this);

        $currency = $this->getRequestedCurrency();
        $rate     = $currency
                        ? ($this->getLiveRate($currency->short_name) ?? $currency->rate)
                        : 1;

        return number_format($resolved * $rate, 2, '.', '');
    }


    protected $appends = ['display_base_price_per_night', 'display_offer_price', 'host_id', 'has_special_pricing', 'display_price_label', 'display_price'];
        protected static function booted()
            {
                static::addGlobalScope('active', function ($q) {
                    $q->where('properties.status', 1)
                      ->where('properties.is_approved', 1);
                });


                static::deleting(function ($property) {

                    $property->photos()->delete();
                    $property->reviews()->delete();
                    $property->amenities()->delete();
                    $property->transports()->delete();
                    $property->room_types()->delete();

                });
            }
        }
