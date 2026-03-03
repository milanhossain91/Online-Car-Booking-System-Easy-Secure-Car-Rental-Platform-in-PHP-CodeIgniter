<?php

namespace App\Services\Booking;

use App\Models\Currency;
use App\Models\PricingRule;
use App\Models\Property;
use App\Models\PropertyRoomType;
use Carbon\Carbon;
use Carbon\CarbonPeriod;

class PricingService
{
    /**
     * Calculate full price breakdown for a booking request.
     * All amounts stored in base currency (USD) + quoted currency snapshot.
     */
    public function calculate(
        Property          $property,
        ?PropertyRoomType $room,
        string            $checkIn,
        string            $checkOut,
        int               $roomsRequested,
        Currency          $quotedCurrency,
        Currency          $baseCurrency,
    ): array {
        $nights         = CarbonPeriod::create($checkIn, (new Carbon($checkOut))->subDay());
        $breakdown      = [];
        $baseTotalPrice = 0;

        // Load all active rules for property/room in one query — no N+1
        $rules = PricingRule::active()
            ->where('property_id', $property->id)
            ->where(function ($q) use ($room) {
                $q->whereNull('room_id');
                if ($room) {
                    $q->orWhere('room_id', $room->id);
                }
            })
            ->orderByDesc('priority')
            ->get();

        foreach ($nights as $night) {
            $priceUsd       = $this->resolveNightPrice($night, $property, $room, $rules);
            $nightTotal     = $priceUsd * $roomsRequested;
            $baseTotalPrice += $nightTotal;

            $breakdown[] = [
                'date'            => $night->toDateString(),
                'day'             => $night->format('l'),
                'price_usd'       => round($priceUsd, 2),
                'rooms_requested' => $roomsRequested,
                'night_total_usd' => round($nightTotal, 2),
                'rule_applied'    => $this->resolveRuleLabel($night, $property, $room, $rules),
            ];
        }

        // Freeze exchange rate at booking time — immutable after this point
        $exchangeRate     = $quotedCurrency->rate ?? 1;
        $quotedTotalPrice = round($baseTotalPrice * $exchangeRate, 2);

        return [
            'base_total_price'     => round($baseTotalPrice, 2),
            'quoted_total_price'   => $quotedTotalPrice,
            'quoted_exchange_rate' => $exchangeRate,
            'price_breakdown'      => [
                'nights'            => count($breakdown),
                'rooms_requested'   => $roomsRequested,
                'base_currency'     => $baseCurrency->short_name,
                'quoted_currency'   => $quotedCurrency->short_name,
                'exchange_rate'     => $exchangeRate,
                'nightly_breakdown' => $breakdown,
                'subtotal_base'     => round($baseTotalPrice, 2),
                'subtotal_quoted'   => $quotedTotalPrice,
                'offer_applied'     => $room
                                        ? (bool) $room->offer_enable
                                        : (bool) $property->offer_enable,
            ],
        ];
    }

    /**
     * Resolve the price (base currency) for a single night.
     *
     * Priority:
     *   1. offer_price (offer_enable = 1)   — always wins
     *   2. Seasonal rule covering this date — room-level beats property-level
     *   3. Weekend / weekday rule           — room-level beats property-level
     *   4. base_price_per_night             — final fallback
     */
    public function resolveNightPrice(
        Carbon            $night,
        Property          $property,
        ?PropertyRoomType $room,
        $rules,
    ): float {
        $source = $room ?? $property;

        // 1. Seasonal — always wins during peak periods, offer cannot override
        // Room-level rule beats property-level, higher priority beats lower
        $seasonal = $rules
            ->where('type', PricingRule::TYPE_SEASONAL)
            ->filter(fn($r) => $r->coversDate($night))
            ->sortByDesc(fn($r) => [$r->room_id ? 1 : 0, $r->priority])
            ->first();

        if ($seasonal) {
            return (float) $seasonal->price_per_night;
        }

        // 2. Offer — only applies outside seasonal periods
        // Offers are marketing tools for low-demand periods, not peak overrides
        if ($source->offer_enable && $source->offer_price) {
            return (float) $source->offer_price;
        }

        // 3. Weekend / weekday rule
        $isWeekend = in_array($night->dayOfWeek, [Carbon::FRIDAY, Carbon::SATURDAY]);
        $type      = $isWeekend ? PricingRule::TYPE_WEEKEND : PricingRule::TYPE_WEEKDAY;

        $dayRule = $rules
            ->where('type', $type)
            ->sortByDesc(fn($r) => [$r->room_id ? 1 : 0, $r->priority])
            ->first();

        if ($dayRule) {
            return (float) $dayRule->price_per_night;
        }

        // 4. Base price fallback
        return (float) ($room?->base_price_per_night ?? $property->base_price_per_night);
    }

    /**
     * Human-readable label for what rule fired — stored in breakdown JSON.
     */
    private function resolveRuleLabel(
        Carbon            $night,
        Property          $property,
        ?PropertyRoomType $room,
        $rules,
    ): string {
        $source    = $room ?? $property;
        $isWeekend = in_array($night->dayOfWeek, [Carbon::FRIDAY, Carbon::SATURDAY]);

        // Mirror exact same priority as resolveNightPrice
        $seasonal = $rules
            ->where('type', PricingRule::TYPE_SEASONAL)
            ->filter(fn($r) => $r->coversDate($night))
            ->first();

        if ($seasonal) return 'seasonal';

        if ($source->offer_enable && $source->offer_price) return 'offer';

        $type    = $isWeekend ? PricingRule::TYPE_WEEKEND : PricingRule::TYPE_WEEKDAY;
        $dayRule = $rules->where('type', $type)->first();

        if ($dayRule) return $type;

        return 'base';
    }

    /**
     * Single-night display price for listing cards.
     * Uses today to determine weekend vs weekday.
     */
    public function displayPrice(Property $property, ?PropertyRoomType $room = null): float
    {
        $rules = PricingRule::active()
            ->where('property_id', $property->id)
            ->when($room, fn($q) => $q->where(
                fn($q2) => $q2->where('room_id', $room->id)->orWhereNull('room_id')
            ))
            ->orderByDesc('priority')
            ->get();

        return $this->resolveNightPrice(Carbon::today(), $property, $room, $rules);
    }
}