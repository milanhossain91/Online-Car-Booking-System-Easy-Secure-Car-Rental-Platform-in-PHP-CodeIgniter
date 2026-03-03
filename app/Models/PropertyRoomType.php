<?php

namespace App\Models;

use App\Services\Booking\PricingService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class PropertyRoomType extends Model
{
    // use SoftDeletes;

    protected $fillable = [
        'property_id',
        'room_type_id',
        'room_name',
        'description',
        'total_rooms',
        'max_adults',
        'max_children',
        'base_price_per_night',
        'offer_enable',
        'offer_price',
        'status',
        'created_by',
        'updated_by',
    ];

    // ----------------------------------------
    // Relationships
    // ----------------------------------------

    public function property()
    {
        return $this->belongsTo(Property::class);
    }

    public function roomType()
    {
        return $this->belongsTo(RoomType::class);
    }

    public function photos()
    {
        return $this->hasMany(PropertyRoomPhoto::class);
    }

    public function amenities()
    {
        return $this->belongsToMany(
            AmenityAndFacility::class,
            'property_room_amenity',
            'property_room_type_id',
            'amenity_and_facility_id'
        );
    }

    public function coverPhoto()
    {
        return $this->hasOne(PropertyRoomPhoto::class)->where('cover', 1);
    }

    // ----------------------------------------
    // Currency Conversion Accessors
    // ----------------------------------------

    public function getDisplayBasePricePerNightAttribute()
    {
        $currencyId = request()->header('X-Currency-Id') ?? 1;
        $currency = Currency::find($currencyId);

        $price = $this->base_price_per_night;

        if ($currency) {
            $rate = $this->getLiveRate($currency->short_name);
            $price *= $rate ?? $currency->rate;
        }

        return number_format($price, 2, '.', '');
    }

    public function getDisplayOfferPriceAttribute()
    {
        if (!$this->offer_enable || !$this->offer_price) {
            return null;
        }

        $currencyId = request()->header('X-Currency-Id') ?? 1;
        $currency = Currency::find($currencyId);

        $price = $this->offer_price;

        if ($currency) {
            $rate = $this->getLiveRate($currency->short_name);
            $price *= $rate ?? $currency->rate;
        }

        return number_format($price, 2, '.', '');
    }

    // ----------------------------------------
    // Live Rate from API / Cache
    // ----------------------------------------

    private function getLiveRate(string $currencyCode): ?float
    {
        $cacheKey = 'exchange_rate_' . strtoupper($currencyCode);

        if (Cache::has($cacheKey)) {
            return (float) Cache::get($cacheKey);
        }

        try {
            $apiKey = env('EXCHANGE_RATES_API_KEY');

            $response = Http::get("https://api.exchangeratesapi.io/v1/latest", [
                'access_key' => $apiKey,
                'base'       => 'USD',
                'symbols'    => strtoupper($currencyCode),
            ]);

            if ($response->status() === 429) {
                Log::warning("[$currencyCode] Rate limit reached — falling back to DB");
                return null;
            }

            if ($response->successful()) {
                $rates = $response->json('rates');
                $rate  = $rates[strtoupper($currencyCode)] ?? null;

                if ($rate) {
                    Cache::put($cacheKey, (float) $rate, now()->addHours(8));
                    Currency::where('short_name', $currencyCode)->update(['rate' => (float) $rate]);
                    return (float) $rate;
                }
            }

        } catch (\Exception $e) {
            Log::error("[$currencyCode] Exception: " . $e->getMessage());
        }

        return null;
    }
    public function getDisplayPriceAttribute(): string
{
    $property = $this->relationLoaded('property') 
                    ? $this->property 
                    : $this->property()->first();

    // If property still null (orphaned room), fall back to base price
    if (!$property) {
        $currency = $this->getRequestedCurrency();
        $rate     = $currency ? ($this->getLiveRate($currency->short_name) ?? $currency->rate) : 1;
        return number_format($this->base_price_per_night * $rate, 2, '.', '');
    }

    $resolved = app(PricingService::class)->displayPrice($property, $this);
    $currency = $this->getRequestedCurrency();
    $rate     = $currency
                    ? ($this->getLiveRate($currency->short_name) ?? $currency->rate)
                    : 1;

    return number_format($resolved * $rate, 2, '.', '');
}

    /**
     * Which rule is active today — for frontend badge display.
     * Values: 'seasonal' | 'offer' | 'weekend' | 'weekday' | 'base'
     */
    public function getDisplayPriceLabelAttribute(): string
    {
        $rules = PricingRule::where('room_id', $this->id)
                            ->where('is_active', 1)
                            ->get();

        // Seasonal first — mirrors PricingService priority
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

    /**
     * True if any active pricing rule exists for this room type.
     */
    public function getHasSpecialPricingAttribute(): bool
    {
        return PricingRule::where('room_id', $this->id)
                          ->where('is_active', 1)
                          ->exists();
    }

    // ─── Helpers ──────────────────────────────────────────────────

    private function getRequestedCurrency(): ?Currency
    {
        $currencyId = request()->header('X-Currency-Id') ?? 1;
        return Currency::find($currencyId);
    }
    protected $appends = ['display_base_price_per_night', 'display_offer_price', 'display_price_label', 'display_price', 'has_special_pricing'];
}
