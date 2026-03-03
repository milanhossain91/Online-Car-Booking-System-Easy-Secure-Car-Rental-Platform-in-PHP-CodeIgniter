<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Currency;
use App\Models\Property;
use App\Models\PropertyBooking;
use App\Models\PropertyRoomType;
use App\Services\Booking\AvailabilityService;
use App\Services\Booking\PricingService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Throwable;

class BookingController extends Controller
{
    public function __construct(
        private readonly PricingService      $pricingService,
        private readonly AvailabilityService $availabilityService,
    ) {}

    // ─── GET /api/properties/{id}/availability ────────────────────

    public function availability(Request $request, int $propertyId)
    {
        $property = Property::find($propertyId);
        if (!$property) {
            return response()->json(['status' => 'error', 'message' => 'Property not found.'], 404);
        }

        try {
            $request->validate([
                'check_in'  => ['required', 'date', 'after_or_equal:today'],
                'check_out' => ['required', 'date', 'after:check_in'],
            ]);
        } catch (ValidationException $e) {
            return response()->json(['status' => 'error', 'message' => 'Validation failed.', 'errors' => $e->errors()], 422);
        }

        $checkIn  = $request->check_in;
        $checkOut = $request->check_out;

        if ($property->has_room_pricing) {
            $rooms = PropertyRoomType::where('property_id', $propertyId)
                ->where('status', 1)
                ->get()
                ->map(function ($room) use ($checkIn, $checkOut, $property) {
                    $available = $this->availabilityService->availableRoomCount($room, $checkIn, $checkOut);
                    return [
                        'room_id'         => $room->id,
                        'room_name'       => $room->room_name,
                        'total_rooms'     => $room->total_rooms,
                        'available_rooms' => $available,
                        'is_available'    => $available > 0,
                        'max_adults'      => $room->max_adults,
                        'max_children'    => $room->max_children,
                        'display_price'   => $this->pricingService->displayPrice($property, $room),
                    ];
                });

            return response()->json(['status' => 'success', 'data' => $rooms]);
        }

        return response()->json([
            'status' => 'success',
            'data'   => [
                'is_available'  => $this->availabilityService->isPropertyAvailable($property, $checkIn, $checkOut),
                'display_price' => $this->pricingService->displayPrice($property),
            ],
        ]);
    }

    // ─── GET /api/properties/{id}/price-estimate ─────────────────

    public function priceEstimate(Request $request, int $propertyId)
    {
        $property = Property::find($propertyId);
        if (!$property) {
            return response()->json(['status' => 'error', 'message' => 'Property not found.'], 404);
        }

        try {
            $request->validate([
                'check_in'        => ['required', 'date', 'after_or_equal:today'],
                'check_out'       => ['required', 'date', 'after:check_in'],
                'room_id'         => ['nullable', 'integer', 'exists:property_room_types,id'],
                'rooms_requested' => ['sometimes', 'integer', 'min:1', 'max:20'],
                'currency_id'     => ['sometimes', 'integer', 'exists:currencies,id'],
            ]);
        } catch (ValidationException $e) {
            return response()->json(['status' => 'error', 'message' => 'Validation failed.', 'errors' => $e->errors()], 422);
        }

        $room           = $request->room_id ? PropertyRoomType::find($request->room_id) : null;
        $baseCurrency   = Currency::findOrFail(1);
        $quotedCurrency = $request->currency_id
                            ? Currency::findOrFail($request->currency_id)
                            : $baseCurrency;

        $result = $this->pricingService->calculate(
            property:       $property,
            room:           $room,
            checkIn:        $request->check_in,
            checkOut:       $request->check_out,
            roomsRequested: $request->integer('rooms_requested', 1),
            quotedCurrency: $quotedCurrency,
            baseCurrency:   $baseCurrency,
        );

        return response()->json(['status' => 'success', 'data' => $result]);
    }

    // ─── POST /api/bookings ───────────────────────────────────────

    public function store(Request $request)
    {
        try {
            $data = $request->validate([
                'property_id'      => ['required', 'integer', 'exists:properties,id'],
                'room_id'          => ['nullable', 'integer', 'exists:property_room_types,id'],
                'rooms_requested'  => ['sometimes', 'integer', 'min:1', 'max:20'],
                'check_in'         => ['required', 'date', 'after_or_equal:today'],
                'check_out'        => ['required', 'date', 'after:check_in'],
                'adults'           => ['required', 'integer', 'min:1'],
                'children'         => ['sometimes', 'integer', 'min:0'],
                'special_requests' => ['nullable', 'string', 'max:1000'],
                'currency_id'      => ['sometimes', 'integer', 'exists:currencies,id'],
            ]);
        } catch (ValidationException $e) {
            return response()->json(['status' => 'error', 'message' => 'Validation failed.', 'errors' => $e->errors()], 422);
        }

        $property       = Property::findOrFail($data['property_id']);
        $room           = isset($data['room_id']) ? PropertyRoomType::find($data['room_id']) : null;
        $roomsRequested = $data['rooms_requested'] ?? 1;
        $baseCurrency   = Currency::findOrFail(1);
        $quotedCurrency = isset($data['currency_id'])
                            ? Currency::findOrFail($data['currency_id'])
                            : $baseCurrency;

        // Availability check via service
        $errors = $this->availabilityService->validate(
            property:       $property,
            room:           $room,
            checkIn:        $data['check_in'],
            checkOut:       $data['check_out'],
            roomsRequested: $roomsRequested,
        );

        if (!empty($errors)) {
            return response()->json(['status' => 'error', 'message' => $errors[0], 'errors' => $errors], 422);
        }

        // Price calculation via service — snapshot frozen at this moment
        $pricing = $this->pricingService->calculate(
            property:       $property,
            room:           $room,
            checkIn:        $data['check_in'],
            checkOut:       $data['check_out'],
            roomsRequested: $roomsRequested,
            quotedCurrency: $quotedCurrency,
            baseCurrency:   $baseCurrency,
        );

        DB::beginTransaction();
        try {
            $booking = PropertyBooking::create([
                'property_id'          => $property->id,
                'room_id'              => $room?->id,
                'rooms_requested'      => $roomsRequested,
                'user_id'              => auth()->id(),
                'check_in'             => $data['check_in'],
                'check_out'            => $data['check_out'],
                'adults'               => $data['adults'],
                'children'             => $data['children'] ?? 0,
                'special_requests'     => $data['special_requests'] ?? null,
                'status'               => PropertyBooking::STATUS_PENDING,
                'payment_status'       => PropertyBooking::PAYMENT_PENDING,
                'base_currency_id'     => $baseCurrency->id,
                'base_total_price'     => $pricing['base_total_price'],
                'quoted_exchange_rate' => $pricing['quoted_exchange_rate'],
                'quoted_currency_id'   => $quotedCurrency->id,
                'quoted_total_price'   => $pricing['quoted_total_price'],
                'price_breakdown'      => $pricing['price_breakdown'],
                'created_by'           => auth()->id(),
            ]);

            DB::commit();

            // Observer fires BookingCreatedGuestMail + BookingCreatedAdminMail automatically

            return response()->json([
                'status'  => 'success',
                'message' => 'Booking submitted successfully. Awaiting confirmation.',
                'data'    => $booking->load(['property', 'room', 'quotedCurrency']),
            ], 201);
        } catch (Throwable $e) {
            DB::rollBack();
            return response()->json(['status' => 'error', 'message' => 'Failed to create booking.', 'error' => $e->getMessage()], 500);
        }
    }

    // ─── GET /api/bookings ────────────────────────────────────────

    public function index(Request $request)
    {
        $bookings = PropertyBooking::where('user_id', auth()->id())
            ->with(['property', 'room', 'quotedCurrency'])
            ->orderByDesc('created_at')
            ->paginate($request->integer('per_page', 10));

        return response()->json($bookings);
    }

    // ─── GET /api/bookings/{id} ───────────────────────────────────

    public function show(int $id)
    {
        $booking = PropertyBooking::where('id', $id)
            ->where('user_id', auth()->id())
            ->with(['property', 'room', 'quotedCurrency', 'baseCurrency'])
            ->first();

        if (!$booking) {
            return response()->json(['status' => 'error', 'message' => 'Booking not found.'], 404);
        }

        return response()->json(['status' => 'success', 'data' => $booking]);
    }

    // ─── POST /api/bookings/{id}/cancel ──────────────────────────

    public function cancel(int $id)
    {
        $booking = PropertyBooking::where('id', $id)
            ->where('user_id', auth()->id())
            ->first();

        if (!$booking) {
            return response()->json(['status' => 'error', 'message' => 'Booking not found.'], 404);
        }

        if (!$booking->isPending() && !$booking->isConfirmed()) {
            return response()->json(['status' => 'error', 'message' => 'This booking cannot be cancelled.'], 422);
        }

        DB::beginTransaction();
        try {
            $booking->update([
                'status'       => PropertyBooking::STATUS_CANCELLED,
                'cancelled_at' => now(),
                'cancelled_by' => auth()->id(),
                'updated_by'   => auth()->id(),
            ]);
            DB::commit();

            // Observer fires BookingCancelledMail automatically

            return response()->json(['status' => 'success', 'message' => 'Booking cancelled successfully.']);
        } catch (Throwable $e) {
            DB::rollBack();
            return response()->json(['status' => 'error', 'message' => 'Failed to cancel booking.'], 500);
        }
    }
}