<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PropertyBooking extends Model
{
   protected $table = 'property_bookings';

    protected $fillable = [
        'property_id',
        'room_id',
        'rooms_requested',
        'user_id',
        'check_in',
        'check_out',
        'adults',
        'children',
        'special_requests',
        'status',
        'payment_status',
        'base_currency_id',
        'base_total_price',
        'quoted_exchange_rate',
        'quoted_currency_id',
        'quoted_total_price',
        'price_breakdown',
        'confirmed_at',
        'confirmed_by',
        'cancelled_at',
        'cancelled_by',
        'rejected_at',
        'rejected_by',
        'rejected_reason',
        'completed_at',
        'completed_by',
        'created_by',
        'updated_by',
    ];

    protected $casts = [
        'check_in'             => 'date',
        'check_out'            => 'date',
        'price_breakdown'      => 'array',
        'base_total_price'     => 'decimal:2',
        'quoted_total_price'   => 'decimal:2',
        'quoted_exchange_rate' => 'decimal:6',
        'confirmed_at'         => 'datetime',
        'cancelled_at'         => 'datetime',
        'rejected_at'          => 'datetime',
        'completed_at'         => 'datetime',
    ];

    // ─── Status Constants ─────────────────────────────────────────

    const STATUS_PENDING   = 'pending';
    const STATUS_CONFIRMED = 'confirmed';
    const STATUS_COMPLETED = 'completed';
    const STATUS_CANCELLED = 'cancelled';
    const STATUS_REJECTED  = 'rejected';

    // ─── Payment Status Constants ─────────────────────────────────

    const PAYMENT_PENDING   = 'pending';
    const PAYMENT_PAID      = 'paid';
    const PAYMENT_CANCELLED = 'cancelled';

    // ─── Relationships ────────────────────────────────────────────

    public function property(): BelongsTo
    {
        return $this->belongsTo(Property::class);
    }

    public function room(): BelongsTo
    {
        return $this->belongsTo(PropertyRoomType::class, 'room_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function baseCurrency(): BelongsTo
    {
        return $this->belongsTo(Currency::class, 'base_currency_id');
    }

    public function quotedCurrency(): BelongsTo
    {
        return $this->belongsTo(Currency::class, 'quoted_currency_id');
    }

    public function confirmedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'confirmed_by');
    }

    public function cancelledBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'cancelled_by');
    }

    public function rejectedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'rejected_by');
    }

    public function completedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'completed_by');
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    // ─── Computed Attributes ──────────────────────────────────────

    public function getNightsAttribute(): int
    {
        return $this->check_in->diffInDays($this->check_out);
    }

    public function getIsWholePropertyAttribute(): bool
    {
        return is_null($this->room_id);
    }

    // ─── Scopes ───────────────────────────────────────────────────

    public function scopePending($query)
    {
        return $query->where('status', self::STATUS_PENDING);
    }

    public function scopeConfirmed($query)
    {
        return $query->where('status', self::STATUS_CONFIRMED);
    }

    public function scopeForProperty($query, int $propertyId)
    {
        return $query->where('property_id', $propertyId);
    }

    public function scopeForRoom($query, int $roomId)
    {
        return $query->where('room_id', $roomId);
    }

    // Bookings overlapping a date range — core availability check
    public function scopeOverlapping($query, string $checkIn, string $checkOut)
    {
        return $query->where('check_in', '<', $checkOut)
                     ->where('check_out', '>', $checkIn);
    }

    // ─── Status Helpers ───────────────────────────────────────────

    public function isPending(): bool   { return $this->status === self::STATUS_PENDING; }
    public function isConfirmed(): bool { return $this->status === self::STATUS_CONFIRMED; }
    public function isCancelled(): bool { return $this->status === self::STATUS_CANCELLED; }
    public function isRejected(): bool  { return $this->status === self::STATUS_REJECTED; }
    public function isCompleted(): bool { return $this->status === self::STATUS_COMPLETED; }
    public function isPaid(): bool      { return $this->payment_status === self::PAYMENT_PAID; }
}
