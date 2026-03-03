<?php
namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\PropertyBookingAmount;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ReserveController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function get_reserved_property_all(Request $request)
    {
        $user = Auth::user();
        
        if(!$user){
            return response()->json([
                'success' => false,
                'message' => 'You are not authenticated!'
            ], 403);
        }

        if ($user->user_type !== 3) {
            return response()->json([
                'success' => false,
                'message' => 'You are not authorized!'
            ], 403);
        }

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
            ->paginate(30);

        return response()->json([
            'status' => 'success',
            'data'   => $bookings
        ]);


    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        //
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        //
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(string $id)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id)
    {
        //
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        //
    }
}
