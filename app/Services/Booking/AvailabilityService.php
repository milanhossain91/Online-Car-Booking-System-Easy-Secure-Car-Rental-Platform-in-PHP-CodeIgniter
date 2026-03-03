<?php

namespace App\Services\Booking;

use App\Models\PropertyBooking;
use App\Models\Property;
use App\Models\PropertyRoomType;

class AvailabilityService
{
    /**
     * Check if a whole property (villa/apartment) is available.
     */
    public function isPropertyAvailable(
        Property $property,
        string   $checkIn,
        string   $checkOut,
        ?int     $excludeBookingId = null
    ): bool {
        if (!$this->withinSeason($property, $checkIn, $checkOut)) {
            return false;
        }

        return PropertyBooking::forProperty($property->id)
            ->whereNull('room_id')
            ->whereIn('status', [PropertyBooking::STATUS_CONFIRMED, PropertyBooking::STATUS_PENDING])
            ->overlapping($checkIn, $checkOut)
            ->when($excludeBookingId, fn($q) => $q->where('id', '!=', $excludeBookingId))
            ->doesntExist();
    }

    /**
     * How many rooms of a type are still available for the date range.
     * Returns 0 if fully booked.
     */
    public function availableRoomCount(
        PropertyRoomType $room,
        string           $checkIn,
        string           $checkOut,
        ?int             $excludeBookingId = null
    ): int {
        $bookedRooms = PropertyBooking::forRoom($room->id)
            ->whereIn('status', [PropertyBooking::STATUS_CONFIRMED, PropertyBooking::STATUS_PENDING])
            ->overlapping($checkIn, $checkOut)
            ->when($excludeBookingId, fn($q) => $q->where('id', '!=', $excludeBookingId))
            ->sum('rooms_requested');

        return max(0, $room->total_rooms - $bookedRooms);
    }

    /**
     * Validate a booking request — returns array of error strings, empty if valid.
     */
    public function validate(
        Property          $property,
        ?PropertyRoomType $room,
        string            $checkIn,
        string            $checkOut,
        int               $roomsRequested  = 1,
        ?int              $excludeBookingId = null
    ): array {
        $errors = [];

        if ($checkIn >= $checkOut) {
            $errors[] = 'Check-out must be after check-in.';
            return $errors;
        }

        $nights = (new \Carbon\Carbon($checkIn))->diffInDays($checkOut);

        if ($property->minimum_stay_nights && $nights < $property->minimum_stay_nights) {
            $errors[] = "Minimum stay is {$property->minimum_stay_nights} nights.";
        }

        if ($property->maximum_stay_nights && $nights > $property->maximum_stay_nights) {
            $errors[] = "Maximum stay is {$property->maximum_stay_nights} nights.";
        }

        if ($room) {
            $available = $this->availableRoomCount($room, $checkIn, $checkOut, $excludeBookingId);
            if ($available < $roomsRequested) {
                $errors[] = $available === 0
                    ? 'No rooms of this type are available for the selected dates.'
                    : "Only {$available} room(s) available for the selected dates.";
            }
        } else {
            if (!$this->isPropertyAvailable($property, $checkIn, $checkOut, $excludeBookingId)) {
                $errors[] = 'This property is not available for the selected dates.';
            }
        }

        return $errors;
    }

    /**
     * Check dates fall within property open season.
     * If check_in_date / check_out_date not set — property is year-round.
     */
    private function withinSeason(Property $property, string $checkIn, string $checkOut): bool
{
    if (!$property->check_in_date && !$property->check_out_date) {
        return true;
    }

    $seasonStart = $property->check_in_date
        ? \Carbon\Carbon::parse($property->check_in_date)->toDateString()
        : null;

    $seasonEnd = $property->check_out_date
        ? \Carbon\Carbon::parse($property->check_out_date)->toDateString()
        : null;

    if ($seasonStart && $checkIn < $seasonStart) {
        return false;
    }

    if ($seasonEnd && $checkOut > $seasonEnd) {
        return false;
    }

    return true;
}
}
