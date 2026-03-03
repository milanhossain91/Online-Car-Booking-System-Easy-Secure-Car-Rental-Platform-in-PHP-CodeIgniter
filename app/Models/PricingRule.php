<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PricingRule extends Model
{
    protected $fillable = [
        'property_id',
        'room_id',
        'type',
        'price_per_night',
        'currency_id',
        'start_date',
        'end_date',
        'priority',
        'is_active',
        'created_by',
        'updated_by',
    ];

    protected $casts = [
        'start_date'      => 'date',
        'end_date'        => 'date',
        'price_per_night' => 'decimal:2',
        'is_active'       => 'boolean',
    ];

    const TYPE_SEASONAL = 'seasonal';
    const TYPE_WEEKEND  = 'weekend';
    const TYPE_WEEKDAY  = 'weekday';

    // ─── Relationships ────────────────────────────────────────────

    public function property(): BelongsTo
    {
        return $this->belongsTo(Property::class);
    }

    public function room(): BelongsTo
    {
        return $this->belongsTo(PropertyRoomType::class, 'room_id');
    }

    public function currency(): BelongsTo
    {
        return $this->belongsTo(Currency::class);
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    // ─── Scopes ───────────────────────────────────────────────────

    public function scopeActive($query)
    {
        return $query->where('is_active', 1);
    }

    public function scopeSeasonal($query)
    {
        return $query->where('type', self::TYPE_SEASONAL);
    }

    public function scopeWeekend($query)
    {
        return $query->where('type', self::TYPE_WEEKEND);
    }

    public function scopeWeekday($query)
    {
        return $query->where('type', self::TYPE_WEEKDAY);
    }

    // Scope: rules that apply to a specific date
    public function scopeForDate($query, Carbon $date)
    {
        return $query->where(function ($q) use ($date) {
            // weekend/weekday — no date range, always apply
            $q->whereNull('start_date')
              ->whereNull('end_date')
              // seasonal — must cover the date
              ->orWhere(function ($q2) use ($date) {
                  $q2->whereNotNull('start_date')
                     ->whereNotNull('end_date')
                     ->whereDate('start_date', '<=', $date)
                     ->whereDate('end_date', '>=', $date);
              });
        });
    }

    public function scopeForProperty($query, int $propertyId)
    {
        return $query->where('property_id', $propertyId);
    }

    public function scopeForRoom($query, int $roomId)
    {
        return $query->where('room_id', $roomId);
    }

    // ─── Helpers ──────────────────────────────────────────────────

    public function isSeasonal(): bool { return $this->type === self::TYPE_SEASONAL; }
    public function isWeekend(): bool  { return $this->type === self::TYPE_WEEKEND; }
    public function isWeekday(): bool  { return $this->type === self::TYPE_WEEKDAY; }

    public function coversDate(Carbon $date): bool
    {
        if ($this->isSeasonal()) {
            return $this->start_date <= $date && $this->end_date >= $date;
        }
        // weekend/weekday always apply — no date restriction
        return true;
    }
}
