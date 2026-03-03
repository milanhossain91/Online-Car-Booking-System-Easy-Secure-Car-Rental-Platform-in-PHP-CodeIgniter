<?php

namespace App\Http\Controllers;

use App\Models\PropertyBooking;
use App\Models\PropertyBookingAmount;
use Illuminate\Http\Request;

class PropertyBookingController extends Controller
{

    public function index(Request $request)
    {
        $status     = $request->status;
        $property   = $request->property;
        $guest      = $request->guest;
        $date_from  = $request->date_from;
        $date_to    = $request->date_to;
        $search     = $request->search;

        $bookings = PropertyBookingAmount::with([
                'guest',
                'property_bookings',
                'property_bookings.property',
                'property_bookings.property.room_types.roomType',
                'property_bookings.property.photos',
                'property_bookings.property.coverPhoto',
            ])

            // ✅ Only bookings of properties created by logged-in user
            ->whereHas('property_bookings.property', function ($q) {
                $q->where('created_by', auth()->id());
            })

            ->when($status, function ($q) use ($status) {
                $q->where('status', $status);
            })

            ->when($guest, function ($q) use ($guest) {
                $q->whereHas('guest', function ($sub) use ($guest) {
                    $sub->where('full_name', 'LIKE', "%$guest%")
                        ->orWhere('email', 'LIKE', "%$guest%")
                        ->orWhere('phone', 'LIKE', "%$guest%");
                });
            })

            ->when($property, function ($q) use ($property) {
                $q->whereHas('property_bookings.property', function ($sub) use ($property) {
                    $sub->where('property_name', 'LIKE', "%$property%");
                });
            })

            ->when($date_from && $date_to, function ($q) use ($date_from, $date_to) {
                $q->whereHas('property_bookings', function ($sub) use ($date_from, $date_to) {
                    $sub->whereBetween('check_in', [$date_from, $date_to])
                        ->orWhereBetween('check_out', [$date_from, $date_to]);
                });
            })

            ->when($search, function ($q) use ($search) {
                $q->where('id', $search)
                ->orWhereHas('guest', function ($sub) use ($search) {
                    $sub->where('full_name', 'LIKE', "%$search%");
                })
                ->orWhereHas('property_bookings.property', function ($sub) use ($search) {
                    $sub->whereRaw(
                        'LOWER(TRIM(property_name)) = ?',
                        [strtolower(trim($search))]
                    );
                });
            })

            ->orderBy('id', 'DESC')
            ->paginate(20);

        return response()->json([
            'status' => 'success',
            'data'   => $bookings
        ]);
    }


    public function userBookings(Request $request)
    {
        $status     = $request->status;
        $property   = $request->property;
        $guest      = $request->guest;
        $date_from  = $request->date_from;
        $date_to    = $request->date_to;
        $search     = $request->search;
        $user_id     = auth()->id();

        $bookings = PropertyBookingAmount::with([
                'guest',
                'property_bookings',
                'property_bookings.property',
                'property_bookings.property.room_types.roomType',
                'property_bookings.property.photos',
                'property_bookings.property.coverPhoto',
            ])

            // ✅ Only bookings of properties created by logged-in user
            ->when($user_id, function ($q) use ($user_id) {
                $q->where('user_id', $user_id);
            })

            ->when($status, function ($q) use ($status) {
                $q->where('status', $status);
            })

            ->when($guest, function ($q) use ($guest) {
                $q->whereHas('guest', function ($sub) use ($guest) {
                    $sub->where('full_name', 'LIKE', "%$guest%")
                        ->orWhere('email', 'LIKE', "%$guest%")
                        ->orWhere('phone', 'LIKE', "%$guest%");
                });
            })

            ->when($property, function ($q) use ($property) {
                $q->whereHas('property_bookings.property', function ($sub) use ($property) {
                    $sub->where('property_name', 'LIKE', "%$property%");
                });
            })

            ->when($date_from && $date_to, function ($q) use ($date_from, $date_to) {
                $q->whereHas('property_bookings', function ($sub) use ($date_from, $date_to) {
                    $sub->whereBetween('check_in', [$date_from, $date_to])
                        ->orWhereBetween('check_out', [$date_from, $date_to]);
                });
            })

            ->when($search, function ($q) use ($search) {
                $q->where('id', $search)
                ->orWhereHas('guest', function ($sub) use ($search) {
                    $sub->where('full_name', 'LIKE', "%$search%");
                })
                ->orWhereHas('property_bookings.property', function ($sub) use ($search) {
                    $sub->whereRaw(
                        'LOWER(TRIM(property_name)) = ?',
                        [strtolower(trim($search))]
                    );
                });
            })

            ->orderBy('id', 'DESC')
            ->paginate(5);

        return response()->json([
            'status' => 'success',
            'data'   => $bookings
        ]);
    }





    // 🔹 Store Booking + Amounts
    public function store(Request $request)
    {
        $validated = $request->validate([
            // booking table (array support)
            'properties'                 => 'required|array',
            'properties.*.property_id'   => 'required|exists:properties,id',
            'properties.*.check_in'      => 'required|date',
            'properties.*.check_out'     => 'required|date|after:properties.*.check_in',

            // amount table
            'user_id'       => 'required|exists:users,id',
            'item_total'    => 'required|numeric',
            'taxes'         => 'nullable|numeric',
            'discount'      => 'nullable|numeric',
            'service_fee'   => 'nullable|numeric',
            'total_payable' => 'required|numeric',
            'status'        => 'nullable|string',
        ]);

        // Create amount record (parent)
        $amount = PropertyBookingAmount::create([
            'user_id'       => $validated['user_id'],
            'item_total'    => $validated['item_total'],
            'taxes'         => $validated['taxes'],
            'discount'      => $validated['discount'],
            'service_fee'   => $validated['service_fee'],
            'total_payable' => $validated['total_payable'],
            'status'        => $validated['status'] ?? 'pending',
        ]);

        // Store multiple bookings
        $bookings = [];

        foreach ($validated['properties'] as $property) {

            // calculate nights for each booking separately
            $nights = (strtotime($property['check_out']) - strtotime($property['check_in'])) / 86400;

            $bookings[] = PropertyBooking::create([
                'property_bookings_amount_id' => $amount->id,
                'property_id' => $property['property_id'],
                'check_in'    => $property['check_in'],
                'check_out'   => $property['check_out'],
                'nights'      => $nights,
            ]);
        }

        return response()->json([
            'status'  => 'success',
            'message' => 'Booking created successfully.',
            'data'    => [
                'amount'   => $amount,
                'bookings' => $bookings
            ]
        ], 201);
    }


    // 🔹 Update Booking + Amounts
    public function update(Request $request, $id)
    {
        $booking = PropertyBooking::findOrFail($id);

        $validated = $request->validate([
            'check_in'    => 'nullable|date',
            'check_out'   => 'nullable|date|after:check_in',

            'amounts'                       => 'nullable|array',
            'amounts.*.id'                  => 'nullable|exists:property_bookings_amount,id',
            'amounts.*.item_total'          => 'nullable|numeric',
            'amounts.*.taxes'               => 'nullable|numeric',
            'amounts.*.discount'            => 'nullable|numeric',
            'amounts.*.service_fee'         => 'nullable|numeric',
            'amounts.*.total_payable'       => 'nullable|numeric',
            'amounts.*.status'              => 'nullable|string',
        ]);

        // Update booking dates
        if (isset($validated['check_in']) && isset($validated['check_out'])) {
            $booking->nights = (strtotime($validated['check_out']) - strtotime($validated['check_in'])) / 86400;
        }

        $booking->update($validated);

        // Update multiple amounts
        if (!empty($validated['amounts'])) {
            foreach ($validated['amounts'] as $amount) {
                PropertyBookingAmount::where('id', $amount['id'])->update($amount);
            }
        }

        return response()->json([
            'status'  => 'success',
            'message' => 'Booking updated successfully.',
            'data'    => $booking->load('amounts')
        ]);
    }

    public function updateStatus(Request $request, $id)
    {
        $validated = $request->validate([
            'status' => 'required|string|in:pending,confirmed,cancelled,completed',
        ]);

        $booking = PropertyBookingAmount::findOrFail($id);

       // dd($booking);

        $booking->update([
            'status' => $validated['status'],
        ]);

        return response()->json([
            'status'  => 'success',
            'message' => 'Booking status updated successfully.',
            'data'    => $booking
        ], 200);
    }


    // 🔹 Delete Booking
    public function destroy($id)
    {
        $booking = PropertyBooking::findOrFail($id);
        $booking->amounts()->delete();
        $booking->delete();

        return response()->json([
            'status' => 'success',
            'message' => 'Booking deleted.'
        ]);
    }

    // 🔹 Upcoming Bookings

    public function upcomingBookings(Request $request)
    {
        $user = auth()->user();
        if(!$user) {
            return response()->json([
                'status' => 'error',
                'message' => 'Unauthorized'
            ], 401);
        }
        if(!$user->isHost()) {
            return response()->json([
                'status' => 'error',
                'message' => 'Forbidden: Only hosts can access upcoming bookings.'
            ], 403);
        }

        $filter = $request->filter; // today | next7 | next30

        $today = now()->toDateString();
        $next7 = now()->addDays(7)->toDateString();
        $next30 = now()->addDays(30)->toDateString();

        $bookings = PropertyBookingAmount::with([
                'guest:id,full_name,email,phone',
                'property_bookings:id,property_bookings_amount_id,property_id,check_in,check_out,nights',
                'property_bookings.property:id,property_name,created_by',
            ])
            ->whereHas('property_bookings', function ($q) use ($filter, $today, $next7, $next30) {
                $q->whereHas('property', function ($q2) {
                    $q2->where('created_by', auth()->id());
                });

                if ($filter === 'today') {
                    $q->whereDate('check_in', $today);
                }

                if ($filter === 'next7') {
                    $q->whereBetween('check_in', [$today, $next7]);
                }

                if ($filter === 'next30') {
                    $q->whereBetween('check_in', [$today, $next30]);
                }
            })
            ->orderBy('id', 'DESC')
            ->get()
            ->map(function ($item) {
                return [
                    'guestname'      => $item->guest->full_name ?? null,
                    'guestemail'      => $item->guest->email ?? null,
                    'check_in'   => $item->property_bookings[0]->check_in ?? null,
                    'check_out'  => $item->property_bookings[0]->check_out ?? null,
                    'property'   => $item->property_bookings[0]->property->property_name ?? null,
                    'nights'     => $item->property_bookings[0]->nights ?? null,
                    'amount'     => $item->total_payable,
                    'status'     => $item->status,
                ];
            });

        return response()->json([
            'status' => 'success',
            'filter' => $filter,
            'data'   => $bookings
        ]);
    }

}
