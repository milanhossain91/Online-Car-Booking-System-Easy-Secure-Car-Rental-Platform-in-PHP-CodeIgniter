<?php

namespace App\Http\Controllers;

use App\Models\Property;
use App\Models\PropertyRoomType;
use App\Models\PropertyRoomPhoto;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class PropertyRoomTypeController extends Controller
{
    private function authorizeProperty($propertyId)
    {
        $user = auth()->user();

        // Admin can manage all properties
        if ($user->user_type == 3) {
            return Property::withoutGlobalScope('active')->find($propertyId);
        }

        // Host can only manage their own properties
        return Property::withoutGlobalScope('active')
            ->where('id', $propertyId)
            ->where('created_by', $user->id)
            ->first();
    }

    // -----------------------------------------------
    // GET /api/property/{id}/rooms
    // List all rooms with photos & amenities
    // -----------------------------------------------
    public function index($propertyId)
    {
        $property = $this->authorizeProperty($propertyId);

        if (!$property) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Property not found or unauthorized.'
            ], 404);
        }

        if (!$property->has_room_pricing) {
            return response()->json([
                'status'  => 'error',
                'message' => 'This property does not use room pricing.'
            ], 422);
        }

        $rooms = PropertyRoomType::where('property_id', $propertyId)
            ->with(['roomType', 'photos', 'amenities'])
            ->get()
            ->map(function ($room) {
                return [
                    'id'                      => $room->id,
                    'room_type_id'            => $room->room_type_id,
                    'room_type'               => $room->roomType,
                    'room_name'               => $room->room_name,
                    'description'             => $room->description,
                    'total_rooms'             => $room->total_rooms,
                    'max_adults'              => $room->max_adults,
                    'max_children'            => $room->max_children,
                    'base_price_per_night'    => $room->base_price_per_night,
                    'display_price'           => $room->display_base_price_per_night,
                    'offer_enable'            => $room->offer_enable,
                    'offer_price'             => $room->offer_price,
                    'display_offer_price'     => $room->display_offer_price,
                    'status'                  => $room->status,
                    'photos'                  => $room->photos,
                    'amenities'               => $room->amenities,
                ];
            });

        return response()->json([
            'status' => 'success',
            'data'   => $rooms,
        ], 200);
    }

    // -----------------------------------------------
    // POST /api/property/{id}/rooms
    // Add multiple rooms to a property
    // -----------------------------------------------
    public function store(Request $request, $propertyId)
    {
        $property = $this->authorizeProperty($propertyId);

        if (!$property) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Property not found or unauthorized.'
            ], 404);
        }

        if (!$property->has_room_pricing) {
            return response()->json([
                'status'  => 'error',
                'message' => 'This property does not use room pricing. Enable has_room_pricing first.'
            ], 422);
        }

        $rooms     = $request->input('rooms') ?? [];
        $roomFiles = $request->file('rooms')  ?? [];

        if (empty($rooms)) {
            return response()->json([
                'status'  => 'error',
                'message' => 'No rooms provided.'
            ], 422);
        }

        DB::beginTransaction();

        try {
            $createdRooms = [];

            foreach ($rooms as $index => $roomData) {
                // Merge photos from files
                if (isset($roomFiles[$index]['photos'])) {
                    $roomData['photos'] = $roomFiles[$index]['photos'];
                }

                // Create room
                $room = PropertyRoomType::create([
                    'property_id'          => $property->id,
                    'room_type_id'         => $roomData['room_type_id'],
                    'room_name'            => $roomData['room_name'],
                    'description'          => $roomData['description']          ?? null,
                    'total_rooms'          => $roomData['total_rooms'],
                    'max_adults'           => $roomData['max_adults']           ?? 1,
                    'max_children'         => $roomData['max_children']         ?? 0,
                    'base_price_per_night' => $roomData['base_price_per_night'],
                    'offer_enable'         => $roomData['offer_enable']         ?? 0,
                    'offer_price'          => $roomData['offer_price']          ?? null,
                    'status'               => 1,
                    'created_by'           => auth()->id(),
                ]);

                // Amenities
                if (!empty($roomData['amenities'])) {
                    $amenities = is_string($roomData['amenities'])
                        ? (json_decode($roomData['amenities'], true) ?? [])
                        : ($roomData['amenities'] ?? []);

                    foreach ($amenities as $amenityId) {
                        DB::table('property_room_amenity')->insert([
                            'property_room_type_id'   => $room->id,
                            'amenity_and_facility_id' => $amenityId,
                        ]);
                    }
                }

                // Photos
                if (!empty($roomData['photos'])) {
                    $roomPhotos = [];
                    foreach ($roomData['photos'] as $photoIndex => $photo) {
                        if (isset($photo['image'])) {
                            $path = $photo['image']->store('property_rooms', 'public');
                            $roomPhotos[] = [
                                'property_room_type_id' => $room->id,
                                'path'                  => $path,
                                'cover'                 => $photoIndex === 0 ? 1 : 0,
                                'created_at'            => now(),
                                'updated_at'            => now(),
                            ];
                        }
                    }
                    if (!empty($roomPhotos)) {
                        PropertyRoomPhoto::insert($roomPhotos);
                    }
                }

                $createdRooms[] = $room->load(['roomType', 'photos', 'amenities']);
            }

            // Auto update base_price_per_night = lowest room price
            $lowestPrice = PropertyRoomType::where('property_id', $property->id)
                ->where('status', 1)
                ->min('base_price_per_night');

            $property->update(['base_price_per_night' => $lowestPrice]);

            DB::commit();

            return response()->json([
                'status'  => 'success',
                'message' => count($createdRooms) . ' room(s) added successfully.',
                'data'    => $createdRooms,
            ], 201);

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'status'  => 'error',
                'message' => $e->getMessage()
            ], 500);
        }
    }

    // -----------------------------------------------
    // PUT /api/property/{id}/rooms/{roomId}
    // Update a single room
    // -----------------------------------------------
    public function update(Request $request, $propertyId, $roomId)
    {
        $property = $this->authorizeProperty($propertyId);

        if (!$property) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Property not found or unauthorized.'
            ], 404);
        }

        $room = PropertyRoomType::where('id', $roomId)
            ->where('property_id', $propertyId)
            ->first();

        if (!$room) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Room not found.'
            ], 404);
        }

        DB::beginTransaction();

        try {
            // Update room info
            $room->update([
                'room_type_id'         => $request->room_type_id         ?? $room->room_type_id,
                'room_name'            => $request->room_name            ?? $room->room_name,
                'description'          => $request->description          ?? $room->description,
                'total_rooms'          => $request->total_rooms          ?? $room->total_rooms,
                'max_adults'           => $request->max_adults           ?? $room->max_adults,
                'max_children'         => $request->max_children         ?? $room->max_children,
                'base_price_per_night' => $request->base_price_per_night ?? $room->base_price_per_night,
                'offer_enable'         => $request->offer_enable         ?? $room->offer_enable,
                'offer_price'          => $request->offer_price          ?? $room->offer_price,
                'status'               => $request->status               ?? $room->status,
                'updated_by'           => auth()->id(),
            ]);

            // Update amenities
            if ($request->has('amenities')) {
                $amenities = is_string($request->amenities)
                    ? (json_decode($request->amenities, true) ?? [])
                    : ($request->amenities ?? []);

                DB::table('property_room_amenity')
                    ->where('property_room_type_id', $room->id)
                    ->delete();

                foreach ($amenities as $amenityId) {
                    DB::table('property_room_amenity')->insert([
                        'property_room_type_id'   => $room->id,
                        'amenity_and_facility_id' => $amenityId,
                    ]);
                }
            }

            // Delete removed photos
            $deletedPhotos = $request->input('deleted_photos') ?? [];
            if (!empty($deletedPhotos)) {
                $oldPhotos = PropertyRoomPhoto::whereIn('id', $deletedPhotos)->get();
                foreach ($oldPhotos as $old) {
                    Storage::disk('public')->delete($old->path);
                }
                PropertyRoomPhoto::whereIn('id', $deletedPhotos)->delete();
            }

            // Add new photos
            $photoFiles = $request->file('photos') ?? [];
            if (!empty($photoFiles)) {
                $roomPhotos = [];
                foreach ($photoFiles as $photoIndex => $photo) {
                    if (isset($photo['image'])) {
                        $path = $photo['image']->store('property_rooms', 'public');
                        $roomPhotos[] = [
                            'property_room_type_id' => $room->id,
                            'path'                  => $path,
                            'cover'                 => $photoIndex === 0 && $room->photos()->count() === 0 ? 1 : 0,
                            'created_at'            => now(),
                            'updated_at'            => now(),
                        ];
                    }
                }
                if (!empty($roomPhotos)) {
                    PropertyRoomPhoto::insert($roomPhotos);
                }
            }

            // Auto update base_price_per_night = lowest room price
            $lowestPrice = PropertyRoomType::where('property_id', $property->id)
                ->where('status', 1)
                ->min('base_price_per_night');

            $property->update(['base_price_per_night' => $lowestPrice]);

            DB::commit();

            return response()->json([
                'status'  => 'success',
                'message' => 'Room updated successfully.',
                'data'    => $room->fresh(['roomType', 'photos', 'amenities']),
            ], 200);

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'status'  => 'error',
                'message' => $e->getMessage()
            ], 500);
        }
    }

    // -----------------------------------------------
    // DELETE /api/property/{id}/rooms/{roomId}
    // Delete a single room
    // -----------------------------------------------
    public function destroy($propertyId, $roomId)
    {
        $property = $this->authorizeProperty($propertyId);

        if (!$property) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Property not found or unauthorized.'
            ], 404);
        }

        $room = PropertyRoomType::where('id', $roomId)
            ->where('property_id', $propertyId)
            ->first();

        if (!$room) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Room not found.'
            ], 404);
        }

        DB::beginTransaction();

        try {
            // Delete photos from storage
            foreach ($room->photos as $photo) {
                Storage::disk('public')->delete($photo->path);
            }

            // Delete amenities pivot
            DB::table('property_room_amenity')
                ->where('property_room_type_id', $room->id)
                ->delete();

            // Delete room photos
            PropertyRoomPhoto::where('property_room_type_id', $room->id)->delete();

            // Delete room
            $room->delete();

            // Auto update base_price_per_night = lowest remaining room price
            $lowestPrice = PropertyRoomType::where('property_id', $property->id)
                ->where('status', 1)
                ->min('base_price_per_night');

            $property->update(['base_price_per_night' => $lowestPrice]);

            DB::commit();

            return response()->json([
                'status'  => 'success',
                'message' => 'Room deleted successfully.',
            ], 200);

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'status'  => 'error',
                'message' => $e->getMessage()
            ], 500);
        }
    }
    // -----------------------------------------------
// POST /api/property/{id}/enable-room-pricing
// Enable or disable room pricing
// -----------------------------------------------
public function toggleRoomPricing(Request $request, $propertyId)
{
    $property = $this->authorizeProperty($propertyId);

    if (!$property) {
        return response()->json([
            'status'  => 'error',
            'message' => 'Property not found or unauthorized.'
        ], 404);
    }

    $enable = $request->input('has_room_pricing');

    if (is_null($enable)) {
        return response()->json([
            'status'  => 'error',
            'message' => 'has_room_pricing field is required. (0 or 1)'
        ], 422);
    }

    DB::beginTransaction();

    try {
        if ($enable == 1) {
            // ✅ Enable room pricing — clear single price
            $property->update([
                'has_room_pricing'     => 1,
                'base_price_per_night' => null,
                'offer_enable'         => 0,
                'offer_price'          => null,
            ]);

            return response()->json([
                'status'  => 'success',
                'message' => 'Room pricing enabled. You can now add rooms to this property.',
                'data'    => $property->fresh(),
            ], 200);

        } else {
            // ❌ Disable room pricing — delete all rooms
            $existingRooms = PropertyRoomType::where('property_id', $property->id)->get();

            foreach ($existingRooms as $room) {
                foreach ($room->photos as $photo) {
                    Storage::disk('public')->delete($photo->path);
                }
                DB::table('property_room_amenity')
                    ->where('property_room_type_id', $room->id)
                    ->delete();
                PropertyRoomPhoto::where('property_room_type_id', $room->id)->delete();
                $room->delete();
            }

            $property->update([
                'has_room_pricing' => 0,
            ]);

            DB::commit();

            return response()->json([
                'status'  => 'success',
                'message' => 'Room pricing disabled. All rooms have been removed.',
                'data'    => $property->fresh(),
            ], 200);
        }

        DB::commit();

    } catch (\Exception $e) {
        DB::rollBack();
        return response()->json([
            'status'  => 'error',
            'message' => $e->getMessage()
        ], 500);
    }
}
}
