<?php

namespace App\Http\Controllers;

use Exception;
use Carbon\Carbon;
use App\Models\Country;
use App\Models\Continent;
use App\Models\Currency;
use App\Models\Property;
use App\Models\RoomType;
use App\Models\ProductLocation;
use App\Models\Offer;
use App\Models\Transport;
use App\Models\StarRating;
use App\Models\PropertyType;
use Illuminate\Http\Request;
use App\Models\PropertyDraft;
use App\Models\PropertyPhoto;
use App\Models\PropertyAmenity;
use App\Models\AmenityAndFacility;
use App\Models\CancellationPolicy;
use App\Models\PropertyDraftPhoto;
use Illuminate\Support\Facades\DB;
use App\Models\PropertyDraftAmenity;
use App\Models\PropertyDraftRoomType;
use App\Models\PropertyDraftTransport;
use App\Models\PropertyRoomType;
use App\Models\PropertyTransport;
use App\Models\City;
use App\Models\Host;
use App\Models\PropertyDraftRoomPhoto;
use App\Models\PropertyRoomPhoto;
use App\Models\User;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Facades\Http;
use AshAllenDesign\LaravelExchangeRates\Classes\ExchangeRate;
use Illuminate\Support\Facades\Cache;

use Illuminate\Support\Facades\Auth;

class PropertyController extends Controller
{
    protected $exchangeRate;

    public function __construct(ExchangeRate $exchangeRate)
    {
        $this->exchangeRate = $exchangeRate;
    }

    //shantana start

    public function statusChange($id)
    {
        $property = Property::withoutGlobalScope('active')->find($id);
        if (!$property) {
            return response()->json([
                'success' => false,
                'message' => 'Property not found!'
            ], 404);
        }
        $created_by = Auth::id();
        if($property->created_by != $created_by){
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized action!'
            ], 403);
        }

        $property->status = $property->status == 1 ? 0 : 1;
        $property->save();

        return response()->json([
            'success' => true,
            'message' => 'Property status changed successfully!',
            'status'  => $property->status
        ], 200);
    }


    //shantana start


    /**
     * Store or update a property draft.
     */
    // public function commaSeparator(Request $request)
    // {
    //     // dd($request->all());
    //     // -----------------------------
    //     // Check user status
    //     // -----------------------------
    //     $user = auth()->user();
    //     if ($user->status != 1) {
    //         return response()->json([
    //             'status' => 'error',
    //             'message' => 'Your account is not active yet. Please contact support.'
    //         ], 403);
    //     }

    //     DB::beginTransaction();

    //     try {

    //         // -----------------------------
    //         // Extract city & country from address (LAST 2 values)
    //         // -----------------------------
    //         $addressParts = explode(',', $request->location_id ?? '');
    //         $addressParts = array_map('trim', $addressParts);

    //         // Remove empty values
    //         $addressParts = array_filter($addressParts, function($value) {
    //             return !empty($value);
    //         });
    //         $addressParts = array_values($addressParts);

    //         $totalParts = count($addressParts);
            
    //         //dd($totalParts);

    //         if ($totalParts < 2) {
    //             throw new \Exception("Invalid property location format. Expected at least 'City, Country'.");
    //         }
    //         $localityParts = [];
    //         if($totalParts >2){
    //             $localityParts = array_slice($addressParts, 0, $totalParts - 2);
    //         }

    //         $countryName = $addressParts[$totalParts - 1]; // Last value = Country
    //         $cityName = $addressParts[$totalParts - 2];     // Second last = City

    //         if (empty($cityName) || empty($countryName)) {
    //             throw new \Exception("Invalid property location format. City and Country cannot be empty.");
    //         }

    //         // -----------------------------
    //         // Check or create city
    //         // -----------------------------
    //         $city = City::firstOrCreate(
    //             ['name' => $cityName],
    //             ['name' => $cityName]
    //         );

    //         // -----------------------------
    //         // Check or create country (using DB query to avoid namespace conflict)
    //         // -----------------------------
    //         $country = DB::table('countries')->where('full_name', $countryName)->first();

    //         if (!$country) {
    //             // Find continent_id (default to Asia)
    //             $continent = DB::table('continents')->where('name', 'Asia')->first();
    //             if (!$continent) {
    //                 throw new \Exception("Continent not found.");
    //             }

    //             $countryId = DB::table('countries')->insertGetId([
    //                 'full_name' => $countryName,
    //                 'continent_id' => $continent->id,
    //                 'created_at' => now(),
    //                 'updated_at' => now(),
    //             ]);
    //         } else {
    //             $countryId = $country->id;
    //         }

    //         // -----------------------------
    //         // Check or create Location using country_id (using DB query)
    //         // -----------------------------
    //         $location = DB::table('property_locations')
    //             ->where('city_id', $city->id)
    //             ->where('country_id', $countryId)
    //             ->where('name', implode(', ', array_merge($localityParts, [$cityName, $countryName])))
    //             ->first();

    //         if (!$location) {
    //             $locationId = DB::table('property_locations')->insertGetId([
    //                 'city_id' => $city->id,
    //                 'country_id' => $countryId,
    //                 'name' => implode(', ', array_merge($localityParts, [$cityName, $countryName])),
    //                 'created_at' => now(),
    //                 'updated_at' => now(),
    //             ]);
    //         } else {
    //             $locationId = $location->id;
    //         }
            

    //         DB::commit();

    //         return response()->json([
    //             'status' => 'success',
    //             'message' => 'Data update successfully.',
    //             'data' => $locationId,
    //         ], 201);

    //     } catch (\Exception $e) {
    //         DB::rollback();
    //         return response()->json([
    //             'status' => 'error',
    //             'message' => $e->getMessage(),
    //         ], 500);
    //     }
    // }
  public function commaSeparator(Request $request)
    {
        // -----------------------------
        // Check user status
        // -----------------------------
        $user = auth()->user();
        if ($user->status != 1) {
            return response()->json([
                'status' => 'error',
                'message' => 'Your account is not active yet. Please contact support.'
            ], 403);
        }
    
        DB::beginTransaction();
    
        try {
    
            // -----------------------------
            // Normalize input
            // -----------------------------
            $locationString = (string) ($request->location_id ?? '');
            $locationString = preg_replace('/[，،।]/u', ',', $locationString);
    
            $addressParts = explode(',', $locationString);
            $addressParts = array_map('trim', $addressParts);
    
            $addressParts = array_filter($addressParts, fn ($v) => !empty($v));
            $addressParts = array_values($addressParts);
    
            $totalParts = count($addressParts);
            // dd($totalParts);
    
            // -----------------------------
            // CASE 1: ONLY COUNTRY
            // -----------------------------
            if ($totalParts === 1) {
    
                $countryName = $addressParts[0];
                $cityName = $addressParts[0]; // Treat the same as city if no city provided
    
                // -----------------------------
                // Check or create country
                // -----------------------------
                $country = DB::table('countries')
                    ->where('full_name', $countryName)
                    ->first();
    
                if (!$country) {
                    $continent = DB::table('continents')
                        ->where('name', 'Asia')
                        ->first();
    
                    if (!$continent) {
                        throw new \Exception("Continent not found.");
                    }
    
                    $countryId = DB::table('countries')->insertGetId([
                        'full_name'     => $countryName,
                        'continent_id'  => $continent->id,
                        'created_at'    => now(),
                        'updated_at'    => now(),
                    ]);
                } else {
                    $countryId = $country->id;
                }
    
                // -----------------------------
                // Check or create city
                // -----------------------------
                $city = City::firstOrCreate(
                    ['name' => $cityName],
                    ['name' => $cityName]
                );
    
                $cityId = $city->id;
    
                // -----------------------------
                // Check or create property location
                // -----------------------------
                $locationName = $cityName . ', ' . $countryName;
    
                $location = DB::table('property_locations')
                    ->where('city_id', $cityId)
                    ->where('country_id', $countryId)
                    ->where('name', $locationName)
                    ->first();
    
                if (!$location) {
                    $locationId = DB::table('property_locations')->insertGetId([
                        'city_id'     => $cityId,
                        'country_id'  => $countryId,
                        'name'        => $locationName,
                        'created_at'  => now(),
                        'updated_at'  => now(),
                    ]);
                } else {
                    $locationId = $location->id;
                }
    
                DB::commit();
    
                return response()->json([
                    'status'      => 'success',
                    'message'     => 'Location saved successfully.',
                    'location_id' => $locationId,
                ], 201);
            }
    
            // -----------------------------
            // INVALID FORMAT
            // -----------------------------
            if ($totalParts < 2) {
                throw new \Exception(
                    "Invalid property location format. Expected 'Country' or 'City, Country'."
                );
            }
    
            // -----------------------------
            // CASE 2: CITY + COUNTRY
            // -----------------------------
            $countryName = $addressParts[$totalParts - 1];
    
            // 👉 CITY = everything except last part
            $cityName = implode(', ', array_slice($addressParts, 0, $totalParts - 1));
    
            if (empty($cityName) || empty($countryName)) {
                throw new \Exception(
                    "Invalid property location format. Expected 'Country' or 'City, Country'."
                );
            }
    
            // -----------------------------
            // Check or create city
            // -----------------------------
            $city = City::firstOrCreate(
                ['name' => $cityName],
                ['name' => $cityName]
            );
    
            // -----------------------------
            // Check or create country
            // -----------------------------
            $country = DB::table('countries')
                ->where('full_name', $countryName)
                ->first();
    
            if (!$country) {
                $continent = DB::table('continents')
                    ->where('name', 'Asia')
                    ->first();
    
                if (!$continent) {
                    throw new \Exception("Continent not found.");
                }
    
                $countryId = DB::table('countries')->insertGetId([
                    'full_name'     => $countryName,
                    'continent_id'  => $continent->id,
                    'created_at'    => now(),
                    'updated_at'    => now(),
                ]);
            } else {
                $countryId = $country->id;
            }
    
            // -----------------------------
            // Property location
            // -----------------------------
            $locationName = $cityName . ', ' . $countryName;
    
            $location = DB::table('property_locations')
                ->where('city_id', $city->id)
                ->where('country_id', $countryId)
                ->where('name', $locationName)
                ->first();
    
            if (!$location) {
                $locationId = DB::table('property_locations')->insertGetId([
                    'city_id'     => $city->id,
                    'country_id'  => $countryId,
                    'name'        => $locationName,
                    'created_at'  => now(),
                    'updated_at'  => now(),
                ]);
            } else {
                $locationId = $location->id;
            }
    
            DB::commit();
    
            return response()->json([
                'status'      => 'success',
                'message'     => 'Location saved successfully.',
                'location_id' => $locationId,
            ], 201);
    
        } catch (\Exception $e) {
    
            DB::rollback();
    
            return response()->json([
                'status'  => 'error',
                'message' => $e->getMessage(),
            ], 500);
        }
    }

public function draftStore(Request $request)
{
    $user = auth()->user();
    if ($user->status != 1) {
        return response()->json([
            'status'  => 'error',
            'message' => 'Your account is not active yet. Please contact support.'
        ], 403);
    }

    DB::beginTransaction();

    try {
        // -----------------------------
        // Decode amenities array
        // -----------------------------
        $amenity_ids = [];
        $rawAmenities = $request->input('amenities_and_facilities');
        if (!empty($rawAmenities)) {
            $amenity_ids = is_string($rawAmenities)
                ? (json_decode($rawAmenities, true) ?? [])
                : $rawAmenities;
        }

        // -----------------------------
        // Decode transport IDs
        // -----------------------------
        $transport_ids = [];
        $rawTransports = $request->input('transports');
        if (!empty($rawTransports)) {
            $transport_ids = is_string($rawTransports)
                ? (json_decode($rawTransports, true) ?? [])
                : $rawTransports;
        }

        // -----------------------------
        // Latitude & Longitude
        // -----------------------------
        $latitude  = null;
        $longitude = null;

        if ($request->map_location) {
            [$latitude, $longitude] = array_map('trim', explode(',', $request->map_location));
        }

        // -----------------------------
        // Store or update property draft
        // -----------------------------
        $property_draft = PropertyDraft::updateOrCreate(
            ['created_by' => $user->id],
            [
                'property_name'          => $request->property_name,
                'property_type_id'       => $request->property_type_id,
                'star_rating_id'         => $request->star_rating_id,
                'description'            => $request->description,
                'street_address'         => $request->street_address,
                'city'                   => $request->city,
                'state_or_province'      => $request->state_or_province,
                'postal_code'            => $request->postal_code,
                'country_id'             => $request->country_id,
                'additional_directions'  => $request->additional_directions,
                'base_price_per_night'   => $request->base_price_per_night,
                'currency_id'            => $request->currency_id,
                'minimum_stay_nights'    => $request->minimum_stay_nights,
                'maximum_stay_nights'    => $request->maximum_stay_nights,
                'enable_instant_booking' => $request->enable_instant_booking,
                'cancellation_policy_id' => $request->cancellation_policy_id,
                'check_in_time'          => $request->check_in_time,
                'check_out_time'         => $request->check_out_time,
                'location_id'            => $request->location_id,
                'check_in_date'          => $request->check_in_date,
                'check_out_date'         => $request->check_out_date,
                'map_location'           => $request->map_location   ?? null,
                'latitude'               => $latitude                ?? null,
                'longitude'              => $longitude               ?? null,
                'offer_enable'           => $request->offer_enable   ?? false,
                'offer_price'            => $request->offer_price,
                'offer_id'               => $request->offer_id,
                'adult'                  => $request->adult,
                'child'                  => $request->child,
                'seo_description'        => $request->seo_description,
                'has_room_pricing'       => $request->has_room_pricing ?? 0, // ✅ NEW
            ]
        );

        // -----------------------------
        // Update Amenities
        // -----------------------------
        PropertyDraftAmenity::where('property_draft_id', $property_draft->id)->delete();
        foreach ($amenity_ids as $id) {
            PropertyDraftAmenity::create([
                'property_draft_id'       => $property_draft->id,
                'amenity_and_facility_id' => $id,
            ]);
        }

        // -----------------------------
        // Update Transport Options
        // -----------------------------
        PropertyDraftTransport::where('property_draft_id', $property_draft->id)->delete();
        foreach ($transport_ids as $id) {
            PropertyDraftTransport::create([
                'property_draft_id' => $property_draft->id,
                'transport_id'      => $id,
            ]);
        }

        // -----------------------------
        // Draft Room Types
        // -----------------------------
        if ($request->has('rooms')) {
            $rooms     = $request->input('rooms') ?? [];
            $roomFiles = $request->file('rooms')  ?? [];

            // Delete all old draft rooms + photos + amenities
            $oldDraftRooms = PropertyDraftRoomType::where('property_draft_id', $property_draft->id)->get();
            foreach ($oldDraftRooms as $oldRoom) {
                foreach ($oldRoom->photos as $photo) {
                    Storage::disk('public')->delete($photo->path);
                }
                DB::table('property_draft_room_amenity')
                    ->where('property_draft_room_type_id', $oldRoom->id)
                    ->delete();
                PropertyDraftRoomPhoto::where('property_draft_room_type_id', $oldRoom->id)->delete();
                $oldRoom->delete();
            }

            // Insert fresh draft rooms
            foreach ($rooms as $index => $roomData) {
                // Merge photos from files
                if (isset($roomFiles[$index]['photos'])) {
                    $roomData['photos'] = $roomFiles[$index]['photos'];
                }

                $draftRoom = PropertyDraftRoomType::create([
                    'property_draft_id'    => $property_draft->id,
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
                ]);

                // Amenities
                if (!empty($roomData['amenities'])) {
                    $amenities = is_string($roomData['amenities'])
                        ? (json_decode($roomData['amenities'], true) ?? [])
                        : ($roomData['amenities'] ?? []);

                    foreach ($amenities as $amenityId) {
                        DB::table('property_draft_room_amenity')->insert([
                            'property_draft_room_type_id' => $draftRoom->id,
                            'amenity_and_facility_id'     => $amenityId,
                        ]);
                    }
                }

                // Photos
                if (!empty($roomData['photos'])) {
                    $roomPhotos = [];
                    foreach ($roomData['photos'] as $photoIndex => $photo) {
                        if (isset($photo['image'])) {
                            $path = $photo['image']->store('property_draft_rooms', 'public');
                            $roomPhotos[] = [
                                'property_draft_room_type_id' => $draftRoom->id,
                                'path'                        => $path,
                                'cover'                       => $photoIndex === 0 ? 1 : 0,
                                'created_at'                  => now(),
                                'updated_at'                  => now(),
                            ];
                        }
                    }
                    if (!empty($roomPhotos)) {
                        PropertyDraftRoomPhoto::insert($roomPhotos);
                    }
                }
            }
        }

        // -----------------------------
        // PHOTO MANAGEMENT
        // -----------------------------
        $deletedPhotos = $request->input('deleted_photos') ?? [];
        if (!empty($deletedPhotos)) {
            PropertyDraftPhoto::whereIn('id', $deletedPhotos)->delete();
        }

        if ($request->has('photos')) {
            $oldPhotos = PropertyDraftPhoto::where('property_draft_id', $property_draft->id)->get();
            foreach ($oldPhotos as $old) {
                Storage::disk('public')->delete($old->path);
            }
            PropertyDraftPhoto::where('property_draft_id', $property_draft->id)->delete();

            foreach ($request->photos as $photo) {
                if (isset($photo['image'])) {
                    $path = $photo['image']->store('property_draft', 'public');
                    PropertyDraftPhoto::create([
                        'property_draft_id' => $property_draft->id,
                        'path'              => $path,
                        'rank'              => $photo['rank']  ?? null,
                        'cover'             => $photo['cover'] ?? 0,
                    ]);
                }
            }
        }

        // Ensure at least one cover photo
        $coverExists = PropertyDraftPhoto::where('property_draft_id', $property_draft->id)
            ->where('cover', 1)
            ->exists();

        if (!$coverExists) {
            $firstPhoto = PropertyDraftPhoto::where('property_draft_id', $property_draft->id)->first();
            if ($firstPhoto) {
                $firstPhoto->update(['cover' => 1]);
            }
        }

        DB::commit();

        return response()->json([
            'status'  => 'success',
            'message' => 'Draft updated successfully.',
            'data'    => $property_draft->load(['amenities', 'photos']),
        ], 201);

    } catch (\Exception $e) {
        DB::rollback();
        return response()->json([
            'status'  => 'error',
            'message' => $e->getMessage(),
        ], 500);
    }
}

    // public function draftStore(Request $request)
    // {
    //     // -----------------------------
    //     // Check user status
    //     // -----------------------------
    //     $user = auth()->user();
    //     if ($user->status != 1) {
    //         return response()->json([
    //             'status' => 'error',
    //             'message' => 'Your account is not active yet. Please contact support.'
    //         ], 403);
    //     }
    
    //     DB::beginTransaction();
    
    //     try {
    //         // -----------------------------
    //         // Decode amenities array
    //         // -----------------------------
    //         $amenity_ids = [];
    //         $rawAmenities = $request->input('amenities_and_facilities');
    //         if (!empty($rawAmenities)) {
    //             $amenity_ids = is_string($rawAmenities) ? json_decode($rawAmenities, true) : $rawAmenities;
    //         }
    
    //         // -----------------------------
    //         // Decode room types array
    //         // -----------------------------
    //         $room_type_ids = [];
    //         $rawRoomTypes = $request->input('room_types');
    //         if (!empty($rawRoomTypes)) {
    //             $room_type_ids = is_string($rawRoomTypes) ? json_decode($rawRoomTypes, true) : $rawRoomTypes;
    //         }
    
    //         // -----------------------------
    //         // Decode transport IDs
    //         // -----------------------------
    //         $transport_ids = [];
    //         $rawTransports = $request->input('transports');
    //         if (!empty($rawTransports)) {
    //             $transport_ids = is_string($rawTransports) ? json_decode($rawTransports, true) : $rawTransports;
    //         }
    
    //         // -----------------------------
    //         // Latitude & Longitude
    //         // -----------------------------
    //         $latitude = null;
    //         $longitude = null;
    
    //         if ($request->map_location) {
    //             [$latitude, $longitude] = array_map('trim', explode(',', $request->map_location));
    //         }
    
    //         // -----------------------------
    //         // Store or update property draft
    //         // -----------------------------
    //         $property_draft = PropertyDraft::updateOrCreate(
    //             ['created_by' => $user->id],
    //             [
    //                 'property_name' => $request->property_name,
    //                 'property_type_id' => $request->property_type_id,
    //                 'star_rating_id' => $request->star_rating_id,
    //                 'description' => $request->description,
    //                 'street_address' => $request->street_address,
    //                 'city' => $request->city, // fixed undefined variable
    //                 'state_or_province' => $request->state_or_province,
    //                 'postal_code' => $request->postal_code,
    //                 'country_id' =>  $request->country_id,
    //                 'additional_directions' => $request->additional_directions,
    //                 'base_price_per_night' => $request->base_price_per_night,
    //                 'currency_id' => $request->currency_id,
    //                 'minimum_stay_nights' => $request->minimum_stay_nights,
    //                 'maximum_stay_nights' => $request->maximum_stay_nights,
    //                 'enable_instant_booking' => $request->enable_instant_booking,
    //                 'cancellation_policy_id' => $request->cancellation_policy_id,
    //                 'check_in_time' => $request->check_in_time,
    //                 'check_out_time' => $request->check_out_time,
    //                 'location_id' => $request->location_id,
    //                 'check_in_date' => $request->check_in_date,
    //                 'check_out_date' => $request->check_out_date,
    //                 'map_location' => $request->map_location ?? null,
    //                 'latitude' => $latitude ?? null,
    //                 'longitude' => $longitude ?? null,
    //                 'offer_enable' => $request->offer_enable ?? false,
    //                 'offer_price' => $request->offer_price,
    //                 'offer_id' => $request->offer_id,
    //                 'adult' => $request->adult,
    //                 'child' => $request->child,
    //                 'seo_description' => $request->seo_description,
    //             ]
    //         );
    
    //         // -----------------------------
    //         // Update Amenities
    //         // -----------------------------
    //         PropertyDraftAmenity::where('property_draft_id', $property_draft->id)->delete();
    //         foreach ($amenity_ids as $id) {
    //             PropertyDraftAmenity::create([
    //                 'property_draft_id' => $property_draft->id,
    //                 'amenity_and_facility_id' => $id
    //             ]);
    //         }
    
    //         // -----------------------------
    //         // Update Room Types
    //         // -----------------------------
    //         PropertyDraftRoomType::where('property_draft_id', $property_draft->id)->delete();
    //         foreach ($room_type_ids as $id) {
    //             PropertyDraftRoomType::create([
    //                 'property_draft_id' => $property_draft->id,
    //                 'room_type_id' => $id
    //             ]);
    //         }
    
    //         // -----------------------------
    //         // Update Transport Options
    //         // -----------------------------
    //         PropertyDraftTransport::where('property_draft_id', $property_draft->id)->delete();
    //         foreach ($transport_ids as $id) {
    //             PropertyDraftTransport::create([
    //                 'property_draft_id' => $property_draft->id,
    //                 'transport_id' => $id
    //             ]);
    //         }
    
    //         // -----------------------------
    //         // PHOTO MANAGEMENT
    //         // -----------------------------
    //         $deletedPhotos = $request->input('deleted_photos', []);
    //         if (!empty($deletedPhotos)) {
    //             PropertyDraftPhoto::whereIn('id', $deletedPhotos)->delete();
    //         }
    
    //         // if ($request->hasFile('photos')) {
    //         //     foreach ($request->file('photos') as $image) {
    //         //         $path = $image->store('property_draft', 'public');
    //         //         PropertyDraftPhoto::create([
    //         //             'property_draft_id' => $property_draft->id,
    //         //             'path' => $path,
    //         //             'cover' => 0
    //         //         ]);
    //         //     }
    //         // }
    //         //shantana added 15 feb 2026
    //         if ($request->has('photos')) {

    //             $oldPhotos = PropertyDraftPhoto::where('property_draft_id', $property_draft->id)->get();

    //             foreach ($oldPhotos as $old) {
    //                 Storage::disk('public')->delete($old->path);
    //             }

    //             PropertyDraftPhoto::where('property_draft_id', $property_draft->id)->delete();

    //             foreach ($request->photos as $photo) {

    //                 if (isset($photo['image'])) {
    //                     $path = $photo['image']->store('property_draft', 'public');

    //                     PropertyDraftPhoto::create([
    //                         'property_draft_id' => $property_draft->id,
    //                         'path'              => $path,
    //                         'rank'              => $photo['rank'] ?? null,
    //                         'cover'             => $photo['cover'] ?? 0,
    //                     ]);
    //                 }
    //             }
    //         }
    
    //         // Ensure at least one cover photo
    //         $coverExists = PropertyDraftPhoto::where('property_draft_id', $property_draft->id)
    //             ->where('cover', 1)
    //             ->exists();
    //         if (!$coverExists) {
    //             $firstPhoto = PropertyDraftPhoto::where('property_draft_id', $property_draft->id)->first();
    //             if ($firstPhoto) {
    //                 $firstPhoto->update(['cover' => 1]);
    //             }
    //         }
    
    //         DB::commit();
    
    //         return response()->json([
    //             'status' => 'success',
    //             'message' => 'Draft updated successfully.',
    //             'data' => $property_draft,
    //         ], 201);
    
    //     } catch (\Exception $e) {
    //         DB::rollback();
    //         return response()->json([
    //             'status' => 'error',
    //             'message' => $e->getMessage(),
    //         ], 500);
    //     }
    // }


    public function createStore(Request $request)
    {
        $user = auth()->user();
        if (!$user) {
            return response()->json([
                'success' => false,
                'message' => 'You are not authenticated!'
            ]);
        }
        $user_type =User::where('id', $user->id)->value('user_type');
        if ($user_type != 3 && $user_type != 2) {
            return response()->json([
                'success' => false,
                'message' => 'You are not authorized!'
            ]);
        }

        $host_status = Host::where('user_id', $user->id)->value('verify_status');

        if ($host_status != 1 && $user_type != 3) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Your Host account is not Verified yet. Please contact support.'
            ], 403);
        }

        DB::beginTransaction();

        try {
            // -----------------------------------------
            // Check if PropertyDraft exists for the user
            // -----------------------------------------
            $draft = PropertyDraft::where('created_by', auth()->id())->first();

            // -----------------------------------------
            // Delete old draft relations if draft exists
            // -----------------------------------------
            if ($draft) {
                PropertyDraftAmenity::where('property_draft_id', $draft->id)->delete();
                PropertyDraftRoomType::where('property_draft_id', $draft->id)->delete();
                PropertyDraftTransport::where('property_draft_id', $draft->id)->delete();
            }

            // -----------------------------------------
            // Property Data
            // -----------------------------------------
            if ($draft) {
                $propertyData = [
                    'property_name'          => $request->has('property_name')          ? $request->property_name          : $draft->property_name,
                    'property_type_id'       => $request->has('property_type_id')       ? $request->property_type_id       : $draft->property_type_id,
                    'star_rating_id'         => $request->has('star_rating_id')         ? $request->star_rating_id         : $draft->star_rating_id,
                    'description'            => $request->has('description')            ? $request->description            : $draft->description,
                    'street_address'         => $request->has('street_address')         ? $request->street_address         : $draft->street_address,
                    'city'                   => $request->has('city')                   ? $request->city                   : $draft->city,
                    'state_or_province'      => $request->has('state_or_province')      ? $request->state_or_province      : $draft->state_or_province,
                    'postal_code'            => $request->has('postal_code')            ? $request->postal_code            : $draft->postal_code,
                    'country_id'             => $request->has('country_id')             ? $request->country_id             : $draft->country_id,
                    'additional_directions'  => $request->has('additional_directions')  ? $request->additional_directions  : $draft->additional_directions,
                    'base_price_per_night'   => $request->has('base_price_per_night')   ? $request->base_price_per_night   : $draft->base_price_per_night,
                    'currency_id'            => $request->has('currency_id')            ? $request->currency_id            : $draft->currency_id,
                    'location_id'            => $request->has('location_id')            ? $request->location_id            : $draft->location_id,
                    'minimum_stay_nights'    => $request->has('minimum_stay_nights')    ? $request->minimum_stay_nights    : $draft->minimum_stay_nights,
                    'maximum_stay_nights'    => $request->has('maximum_stay_nights')    ? $request->maximum_stay_nights    : $draft->maximum_stay_nights,
                    'enable_instant_booking' => $request->has('enable_instant_booking') ? $request->enable_instant_booking : $draft->enable_instant_booking,
                    'cancellation_policy_id' => $request->has('cancellation_policy_id') ? $request->cancellation_policy_id : $draft->cancellation_policy_id,
                    'offer_enable'           => $request->has('offer_enable')           ? $request->offer_enable            : $draft->offer_enable,
                    'offer_price'            => $request->has('offer_price')            ? $request->offer_price            : $draft->offer_price,
                    'offer_id'               => $request->has('offer_id')               ? $request->offer_id               : $draft->offer_id,
                    'seo_description'        => $request->has('seo_description')        ? $request->seo_description        : $draft->seo_description,
                    'has_room_pricing'       => $request->has('has_room_pricing')       ? $request->has_room_pricing       : $draft->has_room_pricing,

                ];
            } else {
                $propertyData = $request->only([
                    'property_name',
                    'property_type_id',
                    'star_rating_id',
                    'description',
                    'street_address',
                    'city',
                    'state_or_province',
                    'postal_code',
                    'additional_directions',
                    'base_price_per_night',
                    'currency_id',
                    'minimum_stay_nights',
                    'maximum_stay_nights',
                    'enable_instant_booking',
                    'cancellation_policy_id',
                    'offer_enable',
                    'offer_price',
                    'location_id',
                    'country_id',
                    'offer_id',
                    'seo_description',
                    'has_room_pricing',
                ]);
            }

            // -----------------------------------------
            // Merge request-only fields
            // -----------------------------------------
            $latitude = null;
            $longitude = null;

            if ($request->map_location) {
                [$latitude, $longitude] = array_map('trim', explode(',', $request->map_location));
            }

            $propertyData = array_merge($propertyData, [
                'check_in_time'  => $request->check_in_time,
                'check_out_time' => $request->check_out_time,
                'check_in_date'  => $request->check_in_date,
                'check_out_date' => $request->check_out_date,
                'map_location'   => $request->map_location ?? null,
                'latitude'       => $latitude ?? null,
                'longitude'      => $longitude ?? null,
                'adult'          => $request->adult ?? 1,
                'child'          => $request->child ?? 0,
                'created_by'     => (int)($request->host_id ?? auth()->id()),
            ]);

            // -----------------------------------------
            // Create Property
            // -----------------------------------------
            $property = Property::create($propertyData);



            // -----------------------------------------
            // Amenities
            // -----------------------------------------
            $amenity_ids = $request->input('amenities_and_facilities', []);
            $amenity_ids = is_string($amenity_ids) ? json_decode($amenity_ids, true) : $amenity_ids;

            foreach ($amenity_ids as $id) {
                PropertyAmenity::create([
                    'property_id'             => $property->id,
                    'amenity_and_facility_id' => $id,
                ]);
            }

            // -----------------------------------------
            // Room Types
            // -----------------------------------------
            // $room_type_ids = $request->input('room_types', []);
            // $room_type_ids = is_string($room_type_ids) ? json_decode($room_type_ids, true) : $room_type_ids;

            // foreach ($room_type_ids as $id) {
            //     PropertyRoomType::create([
            //         'property_id'  => $property->id,
            //         'room_type_id' => $id,
            //     ]);
            // }

            // -----------------------------------------
            // Transports
            // -----------------------------------------
            $transport_ids = $request->input('transports', []);
            $transport_ids = is_string($transport_ids) ? json_decode($transport_ids, true) : $transport_ids;

            foreach ($transport_ids as $id) {
                PropertyTransport::create([
                    'property_id'  => $property->id,
                    'transport_id' => $id,
                ]);
            }

            // -----------------------------------------
            // Photos (NEW + Draft)
            // -----------------------------------------
           $draftPhotos = PropertyDraftPhoto::where('property_draft_id', $draft->id ?? 0)->get();

            $photosToInsert = [];

           if ($request->has('photos')) {
                foreach ($request->photos as $photo) {
                    if (isset($photo['image'])) {
                        $path = $photo['image']->store('property', 'public');

                        $photosToInsert[] = [
                            'property_id' => $property->id,
                            'path'        => $path,
                            'rank'        => $photo['rank'] ?? null,
                            'cover'       => $photo['cover'] ?? 0,
                            'created_at'  => now(),
                            'updated_at'  => now(),
                        ];
                    }
                }
            }

            if (!empty($photosToInsert)) {
                PropertyPhoto::insert($photosToInsert);
            }
            if ($draftPhotos->isNotEmpty()) {
                PropertyDraftPhoto::where('property_draft_id', $draft->id)->delete();
                $draft->delete();
            }
            $coverExists = PropertyPhoto::where('property_id', $property->id)
                ->where('cover', 1)
                ->exists();

            if (!$coverExists) {
                $firstPhoto = PropertyPhoto::where('property_id', $property->id)->first();
                if ($firstPhoto) {
                    $firstPhoto->update(['cover' => 1]);
                }
            }
            // DD($property);

            // -----------------------------------------
            // Rooms (optional - only if has_room_pricing = 1)
            // -----------------------------------------
            // -----------------------------------------
            // Rooms (optional - only if has_room_pricing = 1)
            // -----------------------------------------
            if ($property->has_room_pricing && $request->has('rooms')) {
                $rooms     = $request->input('rooms', []);
                $roomFiles = $request->file('rooms', []); // ← get files separately

                foreach ($rooms as $index => $roomData) {
                    // ✅ Merge photos from files into roomData
                    if (isset($roomFiles[$index]['photos'])) {
                        $roomData['photos'] = $roomFiles[$index]['photos'];
                    }

                    $room = PropertyRoomType::create([
                        'property_id'          => $property->id,
                        'room_type_id'         => $roomData['room_type_id'],
                        'room_name'            => $roomData['room_name'],
                        'description'          => $roomData['description'] ?? null,
                        'total_rooms'          => $roomData['total_rooms'],
                        'max_adults'           => $roomData['max_adults'] ?? 1,
                        'max_children'         => $roomData['max_children'] ?? 0,
                        'base_price_per_night' => $roomData['base_price_per_night'],
                        'offer_enable'         => $roomData['offer_enable'] ?? 0,
                        'offer_price'          => $roomData['offer_price'] ?? null,
                        'status'               => 1,
                        'created_by'           => auth()->id(),
                    ]);

                    // Room Amenities
                    if (!empty($roomData['amenities'])) {
                        $amenities = is_string($roomData['amenities'])
                            ? json_decode($roomData['amenities'], true)
                            : $roomData['amenities'];

                        foreach ($amenities as $amenityId) {
                            DB::table('property_room_amenity')->insert([
                                'property_room_type_id'   => $room->id,
                                'amenity_and_facility_id' => $amenityId,
                            ]);
                        }
                    }

                    // Room Photos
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
                }
                 $lowestPrice = PropertyRoomType::where('property_id', $property->id)
                                ->where('status', 1)
                                ->min('base_price_per_night');

                $property->update(['base_price_per_night' => $lowestPrice]);
            }
            DB::commit();

            return response()->json([
                'status'  => 'success',
                'message' => 'Property created successfully.',
                // 'data'    => $property->fresh(['amenities', 'photos'])
            ], 201);

        } catch (\Exception $e) {

            DB::rollBack();

            return response()->json([
                'status'  => 'error',
                'message' => $e->getMessage()
            ], 500);
        }
    }




//     public function createStore(Request $request)
// 	{
// 		DB::beginTransaction();

// 		try {

// 			// -----------------------------------------
// 			// Check if PropertyDraft exists for the user
// 			// -----------------------------------------
// 			$draft = PropertyDraft::where('created_by', auth()->id())->first();

// 			// -----------------------------------------
// 			// If draft exists → delete old draft relations FIRST
// 			// -----------------------------------------
// 			if ($draft) {
// 				PropertyDraftAmenity::where('property_draft_id', $draft->id)->delete();
// 				PropertyDraftRoomType::where('property_draft_id', $draft->id)->delete();
// 				PropertyDraftTransport::where('property_draft_id', $draft->id)->delete();
// 			}

// 			// -----------------------------------------
// 			// Property Data
// 			// -----------------------------------------
// 			if ($draft) {
// 				$propertyData = [
// 					'property_name'          => $request->property_name ?? $draft->property_name,
// 					'property_type_id'       => $request->property_type_id ?? $draft->property_type_id,
// 					'star_rating_id'         => $request->star_rating_id ?? $draft->star_rating_id,
// 					'description'            => $request->description ?? $draft->description,
// 					'street_address'         => $request->street_address ?? $draft->street_address,
// 					'city'                   => $request->city ?? $draft->city,
// 					'state_or_province'      => $request->state_or_province ?? $draft->state_or_province,
// 					'postal_code'            => $request->postal_code ?? $draft->postal_code,
// 					'country_id'             => $request->country_id ?? $draft->country_id,
// 					'additional_directions'  => $request->additional_directions ?? $draft->additional_directions,
// 					'base_price_per_night'   => $request->base_price_per_night ?? $draft->base_price_per_night,
// 					'currency_id'            => $request->currency_id ?? $draft->currency_id,
// 					'minimum_stay_nights'    => $request->minimum_stay_nights ?? $draft->minimum_stay_nights,
// 					'maximum_stay_nights'    => $request->maximum_stay_nights ?? $draft->maximum_stay_nights,
// 					'enable_instant_booking' => $request->enable_instant_booking ?? $draft->enable_instant_booking,
// 					'cancellation_policy_id' => $request->cancellation_policy_id ?? $draft->cancellation_policy_id,
// 					'offer_price'            => $request->offer_price ?? $draft->offer_price,
// 					'offer_id'               => $request->offer_id ?? $draft->offer_id,
// 				];
// 			} else {
// 				$propertyData = $request->only([
// 					'property_name',
// 					'property_type_id',
// 					'star_rating_id',
// 					'description',
// 					'street_address',
// 					'city',
// 					'state_or_province',
// 					'postal_code',
// 					'country_id',
// 					'additional_directions',
// 					'base_price_per_night',
// 					'currency_id',
// 					'minimum_stay_nights',
// 					'maximum_stay_nights',
// 					'enable_instant_booking',
// 					'cancellation_policy_id',
// 					'offer_price',
// 					'offer_id',
// 				]);
// 			}

// 			// -----------------------------------------
// 			// Merge request-only fields
// 			// -----------------------------------------
// 			$propertyData = array_merge($propertyData, [
// 				'check_in_time'  => $request->check_in_time,
// 				'check_out_time' => $request->check_out_time,
// 				'location_id'    => $request->location_id,
// 				'check_in_date'  => $request->check_in_date,
// 				'check_out_date' => $request->check_out_date,
// 				'map_location'   => $request->map_location ?? null,
// 				'adult'          => $request->adult,
// 				'child'          => $request->child,
// 				'created_by'     => auth()->id(),
// 			]);

// 			// -----------------------------------------
// 			// Create Property
// 			// -----------------------------------------
// 			$property = Property::create($propertyData);

// 			// -----------------------------------------
// 			// Amenities
// 			// -----------------------------------------
// 			$amenity_ids = $request->input('amenities_and_facilities', []);
// 			$amenity_ids = is_string($amenity_ids) ? json_decode($amenity_ids, true) : $amenity_ids;

// 			foreach ($amenity_ids as $id) {
// 				PropertyAmenity::create([
// 					'property_id' => $property->id,
// 					'amenity_and_facility_id' => $id,
// 				]);
// 			}

// 			// -----------------------------------------
// 			// Room Types
// 			// -----------------------------------------
// 			$room_type_ids = $request->input('room_types', []);
// 			$room_type_ids = is_string($room_type_ids) ? json_decode($room_type_ids, true) : $room_type_ids;

// 			foreach ($room_type_ids as $id) {
// 				PropertyRoomType::create([
// 					'property_id' => $property->id,
// 					'room_type_id' => $id,
// 				]);
// 			}

// 			// -----------------------------------------
// 			// Transports
// 			// -----------------------------------------
// 			$transport_ids = $request->input('transports', []);
// 			$transport_ids = is_string($transport_ids) ? json_decode($transport_ids, true) : $transport_ids;

// 			foreach ($transport_ids as $id) {
// 				PropertyTransport::create([
// 					'property_id' => $property->id,
// 					'transport_id' => $id,
// 				]);
// 			}

// 			// -----------------------------------------
// 			// Photos
// 			// -----------------------------------------
// 			if ($request->hasFile('photos')) {
// 				foreach ($request->file('photos') as $image) {
// 					$path = $image->store('property', 'public');

// 					PropertyPhoto::create([
// 						'property_id' => $property->id,
// 						'path' => $path,
// 						'cover' => 0,
// 					]);
// 				}
// 			}

// 			// -----------------------------------------
// 			// Finally delete draft
// 			// -----------------------------------------
// 			if ($draft) {
// 				PropertyDraftPhoto::where('property_draft_id', $draft->id)->delete();
// 				$draft->delete();
// 			}

// 			DB::commit();

// 			return response()->json([
// 				'status' => 'success',
// 				'message' => 'Property created successfully.',
// 				'data' => $property
// 			]);

// 		} catch (\Exception $e) {
// 			DB::rollBack();

// 			return response()->json([
// 				'status' => 'error',
// 				'message' => $e->getMessage()
// 			], 500);
// 		}
// 	}



    // public function createStore(Request $request)
    // {
    //     DB::beginTransaction();

    //     try {
    //         // -----------------------------------------
    //         // Check if PropertyDraft exists for the user
    //         // -----------------------------------------
    //         $draft = PropertyDraft::where('created_by', auth()->id())->first();

    //         if ($draft) {
    //             // Use draft data if exists
    //             $propertyData = [
    //                 'property_name' => $draft->property_name,
    //                 'property_type_id' => $draft->property_type_id,
    //                 'star_rating_id' => $draft->star_rating_id,
    //                 'description' => $draft->description,
    //                 'street_address' => $draft->street_address,
    //                 'city' => $draft->city,
    //                 'state_or_province' => $draft->state_or_province,
    //                 'postal_code' => $draft->postal_code,
    //                 'country_id' => $draft->country_id,
    //                 'additional_directions' => $draft->additional_directions,
    //                 'base_price_per_night' => $draft->base_price_per_night,
    //                 'currency_id' => $draft->currency_id,
    //                 'minimum_stay_nights' => $draft->minimum_stay_nights,
    //                 'maximum_stay_nights' => $draft->maximum_stay_nights,
    //                 'enable_instant_booking' => $draft->enable_instant_booking,
    //                 'cancellation_policy_id' => $draft->cancellation_policy_id,
    //                 'offer_price' => $draft->offer_price,
    //                 'offer_id' => $draft->offer_id,
    //             ];
    //         } else {
    //             // If no draft exists, use request data
    //             $propertyData = $request->only([
    //                 'property_name',
    //                 'property_type_id',
    //                 'star_rating_id',
    //                 'description',
    //                 'street_address',
    //                 'city',
    //                 'state_or_province',
    //                 'postal_code',
    //                 'country_id',
    //                 'additional_directions',
    //                 'base_price_per_night',
    //                 'currency_id',
    //                 'minimum_stay_nights',
    //                 'maximum_stay_nights',
    //                 'enable_instant_booking',
    //                 'cancellation_policy_id',
    //                 'offer_price',
    //                 'offer_id',
    //             ]);
    //         }

    //         // Merge request-only fields
    //         $propertyData = array_merge($propertyData, [
    //             'check_in_time' => $request->check_in_time,
    //             'check_out_time' => $request->check_out_time,
    //             'location_id' => $request->location_id,
    //             'check_in_date' => $request->check_in_date,
    //             'check_out_date' => $request->check_out_date,
    //             'map_location' => $request->map_location ?? null,
    //             'adult' => $request->adult,
    //             'child' => $request->child,
    //             'created_by' => auth()->id(),
    //         ]);

    //         // -----------------------------------------
    //         // Create Property (final)
    //         // -----------------------------------------
    //         $property = Property::create($propertyData);

    //         // -----------------------------------------
    //         // Process amenities
    //         // -----------------------------------------
    //         $amenity_ids = [];
    //         $rawAmenities = $request->input('amenities_and_facilities');

    //         if (!empty($rawAmenities)) {
    //             $amenity_ids = is_string($rawAmenities)
    //                 ? json_decode($rawAmenities, true)
    //                 : $rawAmenities;
    //         }

    //         foreach ($amenity_ids as $id) {
    //             PropertyAmenity::create([
    //                 'property_id' => $property->id,
    //                 'amenity_and_facility_id' => $id,
    //             ]);
    //         }

    //         // -----------------------------------------
    //         // Process room types
    //         // -----------------------------------------
    //         $room_type_ids = [];
    //         $rawRoomTypes = $request->input('room_types');

    //         if (!empty($rawRoomTypes)) {
    //             $room_type_ids = is_string($rawRoomTypes)
    //                 ? json_decode($rawRoomTypes, true)
    //                 : $rawRoomTypes;
    //         }

    //         foreach ($room_type_ids as $id) {
    //             PropertyRoomType::create([
    //                 'property_id' => $property->id,
    //                 'room_type_id' => $id,
    //             ]);
    //         }

    //         // -----------------------------------------
    //         // Process transports
    //         // -----------------------------------------
    //         $transport_ids = [];
    //         $rawTransports = $request->input('transports');

    //         if (!empty($rawTransports)) {
    //             $transport_ids = is_string($rawTransports)
    //                 ? json_decode($rawTransports, true)
    //                 : $rawTransports;
    //         }

    //         foreach ($transport_ids as $id) {
    //             PropertyTransport::create([
    //                 'property_id' => $property->id,
    //                 'transport_id' => $id,
    //             ]);
    //         }

    //         // -----------------------------
    //         // PHOTO MANAGEMENT
    //         // -----------------------------
    //         $deletedPhotos = $request->input('deleted_photos', []);
    //         if (!empty($deletedPhotos)) {
    //             PropertyPhoto::whereIn('id', $deletedPhotos)->delete();
    //         }

    //         // Handle new photo uploads
    //         if ($request->hasFile('photos')) {
    //             foreach ($request->file('photos') as $image) {
    //                 // Store the file in the 'public' disk, under 'property_draft' folder
    //                 $path = $image->store('property_draft', 'public');

    //                 PropertyPhoto::create([
    //                     'property_id' => $property->id,
    //                     'path' => $path,
    //                     'cover' => 0,  // Default cover flag to 0, can be updated later
    //                 ]);
    //             }
    //         }

    //         // -----------------------------------------
    //         // Move related data if draft exists
    //         // -----------------------------------------
    //         if ($draft) {
    //             // Amenities
    //             foreach ($draft->amenities as $am) {
    //                 PropertyAmenity::create([
    //                     'property_id' => $property->id,
    //                     'amenity_and_facility_id' => $am->amenity_and_facility_id,
    //                 ]);
    //             }

    //             // Room Types
    //             foreach ($draft->room_types as $room_type) {
    //                 PropertyRoomType::create([
    //                     'property_id' => $property->id,
    //                     'room_type_id' => $room_type->room_type_id,
    //                 ]);
    //             }

    //             // Transports
    //             foreach ($draft->transports as $transport) {
    //                 PropertyTransport::create([
    //                     'property_id' => $property->id,
    //                     'transport_id' => $transport->transport_id,
    //                 ]);
    //             }

    //             // Photos
    //             foreach ($draft->photos as $photo) {
    //                 PropertyPhoto::create([
    //                     'property_id' => $property->id,
    //                     'path' => $photo->path,
    //                     'cover' => $photo->cover,
    //                 ]);
    //             }

    //             // Delete draft & related data
    //             PropertyDraftAmenity::where('property_draft_id', $draft->id)->delete();
    //             PropertyDraftPhoto::where('property_draft_id', $draft->id)->delete();
    //             PropertyDraftRoomType::where('property_draft_id', $draft->id)->delete();
    //             PropertyDraftTransport::where('property_draft_id', $draft->id)->delete();
    //             $draft->delete();
    //         }

    //         DB::commit();

    //         return response()->json([
    //             'status' => 'success',
    //             'message' => 'Property created successfully.',
    //             'data' => $property
    //         ]);

    //     } catch (\Exception $e) {
    //         DB::rollback();

    //         return response()->json([
    //             'status' => 'error',
    //             'message' => $e->getMessage()
    //         ], 500);
    //     }
    // }





    // public function createStore(Request $request)
    // {
    //     DB::beginTransaction();

    //     try {
    //         $draft = PropertyDraft::where('created_by', auth()->id())->first();

    //         if (!$draft) {
    //             return response()->json([
    //                 'status' => 'error',
    //                 'message' => 'No draft found.'
    //             ], 404);
    //         }

    //         // -----------------------------------------
    //         // Create Property (final)
    //         // -----------------------------------------
    //         $property = Property::create([
    //             'property_name' => $draft->property_name,
    //             'property_type_id' => $draft->property_type_id,
    //             'star_rating_id' => $draft->star_rating_id,
    //             'description' => $draft->description,
    //             'street_address' => $draft->street_address,
    //             'city' => $draft->city,
    //             'state_or_province' => $draft->state_or_province,
    //             'postal_code' => $draft->postal_code,
    //             'country_id' => $draft->country_id,
    //             'additional_directions' => $draft->additional_directions,
    //             'base_price_per_night' => $draft->base_price_per_night,
    //             'currency_id' => $draft->currency_id,
    //             'minimum_stay_nights' => $draft->minimum_stay_nights,
    //             'maximum_stay_nights' => $draft->maximum_stay_nights,
    //             'enable_instant_booking' => $draft->enable_instant_booking,
    //             'cancellation_policy_id' => $draft->cancellation_policy_id,
    //             'check_in_time' => $request->check_in_time,
    //             'check_out_time' => $request->check_out_time,
    //             'location_id' => $request->location_id,
    //             'check_in_date' => $request->check_in_date,
    //             'check_out_date' => $request->check_out_date,
    //             'map_location' => $request->map_location ?? null,
    //             'offer_price' => $draft->offer_price,
    //             'adult' => $request->adult,
    //             'child' => $request->child,
    //             'created_by' => auth()->id(),
    //         ]);

    //         // -----------------------------------------
    //         // Move Amenities
    //         // -----------------------------------------
    //         foreach ($draft->amenities as $am) {
    //             PropertyAmenity::create([
    //                 'property_id' => $property->id,
    //                 'amenity_and_facility_id' => $am->amenity_and_facility_id,
    //             ]);
    //         }


    //         // -----------------------------
    //         // Update Room Types
    //         // -----------------------------

    //         foreach ($draft->room_types as $room_type) {
    //             PropertyRoomType::create([
    //                 'property_id' => $property->id,
    //                 'room_type_id' => $room_type->room_type_id,
    //             ]);
    //         }

    //         foreach ($draft->transports as $transport) {
    //             PropertyTransport::create([
    //                 'property_id' => $property->id,
    //                 'transport_id' => $transport->transport_id,
    //             ]);
    //         }




    //         // -----------------------------------------
    //         // Move Photos
    //         // -----------------------------------------
    //         foreach ($draft->photos as $photo) {
    //             PropertyPhoto::create([
    //                 'property_id' => $property->id,
    //                 'path' => $photo->path,
    //                 'cover' => $photo->cover,
    //             ]);
    //         }

    //         // -----------------------------------------
    //         // Delete Draft & Related Data
    //         // -----------------------------------------
    //         PropertyDraftAmenity::where('property_draft_id', $draft->id)->delete();
    //         PropertyDraftPhoto::where('property_draft_id', $draft->id)->delete();
    //         PropertyDraftRoomType::where('property_draft_id', $draft->id)->delete();
    //         PropertyDraftTransport::where('property_draft_id', $draft->id)->delete();
    //         $draft->delete();

    //         DB::commit();

    //         return response()->json([
    //             'status' => 'success',
    //             'message' => 'Property created successfully.',
    //             'data' => $property
    //         ]);

    //     } catch (\Exception $e) {
    //         DB::rollback();

    //         return response()->json([
    //             'status' => 'error',
    //             'message' => $e->getMessage()
    //         ], 500);
    //     }
    // }



    /**
     * Parse time safely (12-hour or 24-hour format)
     */
    protected function parseTime($time)
    {
        if (empty($time)) {
            return null;
        }

        try {
            // 12-hour format: 10:00 AM
            return Carbon::createFromFormat('h:i A', $time)->format('h:i A');
        } catch (\Exception $e) {
            try {
                // 24-hour format: 22:30
                return Carbon::createFromFormat('H:i', $time)->format('h:i A');
            } catch (\Exception $e) {
                throw new \Exception('Invalid time format provided. Please use a valid 12-hour format (e.g., 10:00 AM).');
            }
        }
    }
    
    public function getLastDraft()
    {
        try {
            $draft = PropertyDraft::with([
                'amenities',
                'photos',
                'country',
                'room_types.photos',
                'room_types.amenities',
                'transports',
                'locations.city',
                'locations.country',
            ])
            ->where('created_by', auth()->id())
            ->latest()
            ->first();
    
            if (!$draft) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'No draft found for this user.'
                ], 404);
            }
    
            // -----------------------------
            // Adjust locations: handle single location object safely
            // -----------------------------
            if ($draft->locations) {
                $location = $draft->locations;
    
                // If city name == country full_name, show only country
                if (
                    isset($location->city->name) &&
                    isset($location->country->full_name) &&
                    $location->city->name === $location->country->full_name
                ) {
                    $location->name = $location->country->full_name;
                }
    
                // Optionally, remove null values for cleaner response
                $location->city = $location->city ?? null;
                $location->country = $location->country ?? null;
    
                // Assign cleaned location back
                $draft->locations = $location;
            }
    
            // -----------------------------
            // Optionally remove null top-level fields
            // -----------------------------
            $draftArray = $draft->toArray();
            $draftArray = array_filter($draftArray, function($value) {
                return !is_null($value);
            });
    
            return response()->json([
                'status' => 'success',
                'message' => 'Last draft retrieved successfully.',
                'data' => $draftArray
            ], 200);
    
        } catch (\Exception $e) {
            return response()->json([
                'status'  => 'error',
                'message' => $e->getMessage()
            ], 500);
        }
    }





    // public function getLastDraft()
    // {
    //     try {
    //         $draft = PropertyDraft::with([
    //             'amenities',
    //             'photos',
    //             'country',
    //             'room_types',
    //             'transports',
    //             'locations',
    //             'locations.city',
    //             'locations.country',

    //         ])
    //         ->where('created_by', auth()->id())
    //         ->latest()
    //         ->first();

    //         if (!$draft) {
    //             return response()->json([
    //                 'status' => 'error',
    //                 'message' => 'No draft found for this user.'
    //             ], 404);
    //         }

    //         return response()->json([
    //             'status' => 'success',
    //             'message' => 'Last draft retrieved successfully.',
    //             'data' => $draft
    //         ], 200);

    //     } catch (\Exception $e) {
    //         return response()->json([
    //             'status' => 'error',
    //             'message' => $e->getMessage()
    //         ], 500);
    //     }
    // }

    public function draftPhotoDelete($photoId)
    {
        try {
            $photo = PropertyDraftPhoto::find($photoId);

            if (!$photo) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Photo not found.'
                ], 404);
            }

            // Delete physical file if exists
            if ($photo->photo && Storage::disk('public')->exists($photo->photo)) {
                Storage::disk('public')->delete($photo->photo);
            }

            // Delete database record
            $photo->delete();

            return response()->json([
                'status' => 'success',
                'message' => 'Photo deleted successfully.'
            ], 200);

        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => $e->getMessage(),
            ], 500);
        }
    }

    public function propertyPhotoDelete($photoId)
    {
        try {
            $photo = PropertyPhoto::find($photoId);

            if (!$photo) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Photo not found.'
                ], 404);
            }

            // Delete physical file if exists
            if ($photo->photo && Storage::disk('public')->exists($photo->photo)) {
                Storage::disk('public')->delete($photo->photo);
            }

            // Delete database record
            $photo->delete();

            return response()->json([
                'status' => 'success',
                'message' => 'Photo deleted successfully.'
            ], 200);

        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => $e->getMessage(),
            ], 500);
        }
    }

    public function list(Request $request)
    {
        try {
            $status  = $request->status;
            $location_id  = $request->location_id;
            $propertyName = $request->property_name;

            $properties = Property::withoutGlobalScope('active')->with([
                    'country',
                    'photos',
                    'amenities',
                    'reviews.user',
                    'room_types',
                    'transports',
                    'locations',
                    'locations.city',
                    'locations.country',
                ])
                ->where('created_by', auth()->id())

                // 🔍 Filter by status
                ->when($status, function ($q) use ($status) {
                    $q->where('status', $status);
                })

                // 🔍 Filter by location_id
                ->when($location_id, function ($q) use ($location_id) {
                    $q->where('location_id', $location_id);
                })

                // 🔍 Search by property_name
                ->when($propertyName, function ($q) use ($propertyName) {
                    $q->where('property_name', 'LIKE', '%' . $propertyName . '%');
                })

                ->get();

            return response()->json([
                'status' => 'success',
                'data'   => $properties,
            ], 200);

        } catch (\Exception $e) {
            return response()->json([
                'status'  => 'error',
                'message' => $e->getMessage(),
            ], 500);
        }
    }


    public function topList(Request $request)
    {
        try {

            // -----------------------------
            // 1️⃣ Detect current country
            // -----------------------------
            $currentCountry = $request->input('current_country');

            // -----------------------------
            // 2️⃣ Query builder (same pattern)
            // -----------------------------
            $getProperties = function ($country = null, $continentId = null) {

                return Property::where('status', 1)->with([
                        'country',
                        'photos',
                        'amenities',
                        'reviews.user',
                        'room_types',
                        'transports',
                        'locations',
                        'locations.city',
                        'locations.country',
                    ])
                    ->when($country, function ($q) use ($country) {
                        $q->whereHas('locations.country', function ($c) use ($country) {
                            $c->where('name', $country);
                        });
                    })
                    ->when($continentId, function ($q) use ($continentId) {
                        $q->whereHas('locations.country', function ($c) use ($continentId) {
                            $c->where('continent_id', $continentId);
                        });
                    })
                    ->withCount('reviews')
                    ->withSum('reviews', 'rating')
                    ->orderByDesc('id')
                    ->take(8)
                    ->get()
                    ->map(function ($property) {

                        $totalReviews = $property->reviews_count;
                        $totalRating  = $property->reviews_sum_rating ?? 0;

                        $property->rating_out_of_5 = $totalReviews > 0
                            ? round($totalRating / $totalReviews, 1)
                            : 0;

                        return $property;
                    });
            };

            // -----------------------------
            // 3️⃣ Primary fetch (country)
            // -----------------------------
            $properties = $getProperties($currentCountry);

            // -----------------------------
            // 4️⃣ Fallback (continent wise)
            // -----------------------------
            if ($properties->isEmpty()) {

                $continentId = \App\Models\Country::where('name', $currentCountry)
                    ->value('continent_id');

                if ($continentId) {
                    $properties = $getProperties(null, $continentId);
                }
            }

            // -----------------------------
            // 5️⃣ Response
            // -----------------------------
            return response()->json([
                'status'          => 'success',
                'current_country' => $currentCountry,
                'data'            => $properties,
            ], 200);

        } catch (\Exception $e) {

            return response()->json([
                'status'  => 'error',
                'message' => $e->getMessage(),
            ], 500);
        }
    }



    public function showDetails($id)
    {
        try {

            $property = Property::with([
                    'country',
                    'photos',
                    'amenities',
                    'reviews.user',
                    'room_types.photos',
                    'room_types.amenities',
                    'transports',
                    'locations',
                    'locations.city',
                    'locations.country',
                ])
                ->withCount('reviews')
                ->withSum('reviews', 'rating')
                ->find($id);

            if (!$property) {
                return response()->json([
                    'status'  => 'error',
                    'message' => 'Property not found.'
                ], 404);
            }

            // ⭐ rating out of 5 (same logic as your other APIs)
            $totalReviews = $property->reviews_count;
            $totalRating  = $property->reviews_sum_rating ?? 0;

            $property->rating_out_of_5 = $totalReviews > 0
                ? round($totalRating / $totalReviews, 1)
                : 0;

            return response()->json([
                'status' => 'success',
                'data'   => $property,
            ], 200);

        } catch (\Exception $e) {

            return response()->json([
                'status'  => 'error',
                'message' => $e->getMessage(),
            ], 500);
        }
    }


    public function showproPertiesDetails($id)
    {
        try {

            $property = Property::with([
                    'country',
                    'photos',
                    'amenities.amenitiesfacities',
                    'reviews.user',
                    'room_types',
                    'transports',
                    'locations',
                    'locations.city',
                    'locations.country',
                ])
                ->withCount('reviews')
                ->withSum('reviews', 'rating')
                ->find($id);

            if (!$property) {
                return response()->json([
                    'status'  => 'error',
                    'message' => 'Property not found.'
                ], 404);
            }

            // ⭐ rating out of 5 (same logic as your other APIs)
            $totalReviews = $property->reviews_count;
            $totalRating  = $property->reviews_sum_rating ?? 0;

            $property->rating_out_of_5 = $totalReviews > 0
                ? round($totalRating / $totalReviews, 1)
                : 0;

            return response()->json([
                'status' => 'success',
                'data'   => $property,
            ], 200);

        } catch (\Exception $e) {

            return response()->json([
                'status'  => 'error',
                'message' => $e->getMessage(),
            ], 500);
        }
    }






    public function create()
    {
        try {
            $propertyTypes = PropertyType::where('status', 1)->get();
            $starRatings = StarRating::where('status', 1)->get();
            $amenities = AmenityAndFacility::where('status', 1)->get();
            $countries = Country::where('status', 1)->get();
            $currencies = Currency::where('status', 1)->get();
            $cancellationPolicies = CancellationPolicy::where('status', 1)->get();
            $roomTypes = RoomType::where('status', 1)->get();
            $transports = Transport::where('status', 1)->get();

            return response()->json([
                'status' => 'success',
                'data' => [
                    'property_types' => $propertyTypes,
                    'star_ratings' => $starRatings,
                    'amenities' => $amenities,
                    'countries' => $countries,
                    'currencies' => $currencies,
                    'cancellation_policies' => $cancellationPolicies,
                    'room_types' => $roomTypes,
                    'transports' => $transports,
                ],
            ], 200);

        } catch (Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => $e->getMessage(),
            ], 500);
        }
    }
    


    public function propertyShow($id)
    {
        try {
            $property = Property::withoutGlobalScope('active')->with([
                    'country',
                    'photos',
                    'amenities',
                    'reviews.user',
                    'room_types.photos',
                    'room_types.amenities',
                    'transports',
                    'locations',
                    'locations.city',
                    'locations.country',
                ])
                ->where('id', $id)
                ->where('created_by', auth()->id()) // optional: restrict to owner
                ->first();
                
                if (!$property) {
                    return response()->json([
                        'status' => 'error',
                        'message' => 'No draft found for this user.'
                    ], 404);
                }
        
                // -----------------------------
                // Adjust locations: handle single location object safely
                // -----------------------------
                if ($property->locations) {
                    $location = $property->locations;
        
                    // If city name == country full_name, show only country
                    if (
                        isset($location->city->name) &&
                        isset($location->country->full_name) &&
                        $location->city->name === $location->country->full_name
                    ) {
                        $location->name = $location->country->full_name;
                    }
        
                    // Optionally, remove null values for cleaner response
                    $location->city = $location->city ?? null;
                    $location->country = $location->country ?? null;
        
                    // Assign cleaned location back
                    $property->locations = $location;
                }
        
                // -----------------------------
                // Optionally remove null top-level fields
                // -----------------------------
                $draftArray = $property->toArray();
                $draftArray = array_filter($draftArray, function($value) {
                    return !is_null($value);
                });

            if (!$property) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Property not found.'
                ], 404);
            }

            return response()->json([
                'status' => 'success',
                'data' => $property
            ], 200);

        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => $e->getMessage()
            ], 500);
        }
    }

    public function propertyOffers()
    {
        try {
            $offers = Property::with([
                    'country',
                    'photos',
                    'amenities',
                    'reviews.user',
                    'room_types',
                    'transports',
                    'locations',
                    'locations.city',
                    'locations.country',
                ])
                ->whereNotNull('offer_price')
                ->where('offer_price', '>', 0)
                ->orderBy('offer_price', 'ASC')
                ->get();

            return response()->json([
                'status' => 'success',
                'title' => 'Offers',
                'subtitle' => 'Promotions, deals, and special offers for you',
                'data' => $offers
            ], 200);

        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => $e->getMessage()
            ], 500);
        }
    }


    public function lateEscapeDeals(Request $request)
    {
        try {
            // 1️⃣ Pagination
            $page    = (int) $request->query('page', 1);
            $perPage = (int) $request->query('per_page', 8);

            // 2️⃣ Base query
            $query = Property::with([
                    'country',
                    'photos',
                    'amenities',
                    'reviews.user',
                    'room_types',
                    'transports',
                    'locations',
                    'locations.city',
                    'locations.country',
                ])
                ->whereNotNull('offer_price')
                ->whereColumn('base_price_per_night', '>', 'offer_price')
                ->select('*')
                ->selectRaw('
                    ((base_price_per_night - offer_price) / base_price_per_night) * 100 as discount_percent
                ')
                ->withCount('reviews')
                ->withSum('reviews', 'rating')
                ->havingRaw('discount_percent >= ?', [15])
                ->orderBy('discount_percent', 'DESC')
                ->orderBy('id', 'DESC');

            // 3️⃣ Pagination (EXECUTE QUERY)
            $deals = $query->paginate($perPage, ['*'], 'page', $page);

            // 4️⃣ Rating calculation after pagination
            $deals->getCollection()->transform(function ($property) {
                $totalReviews = $property->reviews_count;
                $totalRating  = $property->reviews_sum_rating ?? 0;

                $property->rating_out_of_5 = $totalReviews > 0
                    ? round($totalRating / $totalReviews, 1)
                    : 0;

                return $property;
            });

            // 5️⃣ Response
            return response()->json([
                'status'    => 'success',
                'title'     => 'Late Escape Deals',
                'subtitle'  => 'Go for a good time, not a long time',
                'subtitle2' => 'Squeeze out the last bit of sun with at least 15% off',
                'data'      => $deals->items(),
                'pagination'=> [
                    'current_page' => $deals->currentPage(),
                    'per_page'     => $deals->perPage(),
                    'total'        => $deals->total(),
                    'last_page'    => $deals->lastPage(),
                ],
            ], 200);

        } catch (\Exception $e) {
            return response()->json([
                'status'  => 'error',
                'message' => $e->getMessage()
            ], 500);
        }
    }


    public function offerDetails(Request $request)
    {
        try {
            // -----------------------------
            // Fetch all offers
            // -----------------------------
            $offerDetails = Offer::where('status', '=', 1)->get();

            // Map only required fields
            $offerInfo = $offerDetails->map(function($offer) {
                return [
                    'id'      => $offer->id,
                    'title'      => $offer->title,
                    'subtitle'   => $offer->subtitle,
                    'content'    => $offer->content,
                    'photo_path' => $offer->photo_path,
                    'meta_title' => $offer->meta_title,
                    'meta_description' => $offer->meta_description,
                ];
            });

            // -----------------------------
            // 1️⃣ Pagination
            // -----------------------------
            $page    = (int) $request->query('page', 1);
            $perPage = (int) $request->query('per_page', 8);

            // -----------------------------
            // 2️⃣ Base query
            // -----------------------------
            $query = Property::with([
                    'country',
                    'photos',
                    'amenities',
                    'reviews.user',
                    'room_types',
                    'transports',
                    'locations',
                    'offers',
                    'locations.city',
                    'locations.country',
                ])
                ->whereNotNull('offer_price')
                ->whereColumn('base_price_per_night', '>', 'offer_price')
                ->select('*')
                ->selectRaw('((base_price_per_night - offer_price) / base_price_per_night) * 100 as discount_percent')
                ->withCount('reviews')
                ->withSum('reviews', 'rating')
                ->havingRaw('discount_percent >= ?', [15])
                ->orderBy('discount_percent', 'DESC')
                ->orderBy('id', 'DESC');

            // -----------------------------
            // 3️⃣ Pagination (execute query)
            // -----------------------------
            $deals = $query->paginate($perPage, ['*'], 'page', $page);

            // -----------------------------
            // 4️⃣ Rating calculation after pagination
            // -----------------------------
            $deals->getCollection()->transform(function ($property) {
                $totalReviews = $property->reviews_count;
                $totalRating  = $property->reviews_sum_rating ?? 0;

                $property->rating_out_of_5 = $totalReviews > 0
                    ? round($totalRating / $totalReviews, 1)
                    : 0;

                return $property;
            });

            // -----------------------------
            // 5️⃣ Response
            // -----------------------------
            return response()->json([
                'status'     => 'success',
                'offers'     => $offerInfo,            // All offers with title, subtitle, content, photo_path
                'data'       => $deals->items(),       // Paginated properties
                'pagination' => [
                    'current_page' => $deals->currentPage(),
                    'per_page'     => $deals->perPage(),
                    'total'        => $deals->total(),
                    'last_page'    => $deals->lastPage(),
                ],
            ], 200);

        } catch (\Exception $e) {
            return response()->json([
                'status'  => 'error',
                'message' => $e->getMessage()
            ], 500);
        }
    }





   public function vacationRentals(Request $request)
    {
        try {
            // 1️⃣ Vacation property types
            $vacationTypeIds = [1, 2, 3, 4, 5]; // Change based on your DB

            // 2️⃣ Pagination
            $page    = (int) $request->query('page', 1);
            $perPage = (int) $request->query('per_page', 8);

            // 3️⃣ Base query
            $query = Property::with([
                    'country',
                    'photos',
                    'amenities',
                    'reviews.user',
                    'room_types',
                    'transports',
                    'locations',
                    'locations.city',
                    'locations.country',
                ])
                ->whereIn('property_type_id', $vacationTypeIds)
                ->withCount('reviews')
                ->withSum('reviews', 'rating')
                ->orderBy('base_price_per_night', 'ASC')
                ->orderBy('id', 'DESC');

            // 4️⃣ Pagination (EXECUTE QUERY)
            $rentals = $query->paginate($perPage, ['*'], 'page', $page);

            // 5️⃣ Rating calculation AFTER pagination
            $rentals->getCollection()->transform(function ($property) {

                $totalReviews = $property->reviews_count;
                $totalRating  = $property->reviews_sum_rating ?? 0;

                $property->rating_out_of_5 = $totalReviews > 0
                    ? round($totalRating / $totalReviews, 1)
                    : 0;

                return $property;
            });

            // 6️⃣ Response
            return response()->json([
                'status'    => 'success',
                'title'     => 'Vacation Rentals',
                'subtitle'  => 'Live the dream in a vacation home',
                'subtitle2' => 'Choose from houses, villas, cabins, and more',
                'pagination'=> [
                    'current_page' => $rentals->currentPage(),
                    'per_page'     => $rentals->perPage(),
                    'total'        => $rentals->total(),
                    'last_page'    => $rentals->lastPage(),
                ],
                'data'      => $rentals->items()
            ], 200);

        } catch (\Exception $e) {
            return response()->json([
                'status'  => 'error',
                'message' => $e->getMessage()
            ], 500);
        }
    }




    // public function trendingDestinations(Request $request)
    // {
    //     try {

    //         // -----------------------------
    //         // 1️⃣ Detect current country
    //         // -----------------------------
    //         $currentCountry = $request->input('current_country');
    //         $continentId    = null;

    //         // -----------------------------
    //         // 2️⃣ Pagination
    //         // -----------------------------
    //         $page    = (int) $request->query('page', 1);
    //         $perPage = (int) $request->query('per_page', 6);

    //         // -----------------------------
    //         // 3️⃣ Query builder (same pattern)
    //         // -----------------------------
    //         $buildQuery = function ($country = null, $continentId = null) {

    //             return Property::query()
    //                 ->join('property_locations', 'properties.location_id', '=', 'property_locations.id')
    //                 ->join('cities', 'property_locations.city_id', '=', 'cities.id')
    //                 ->join('countries', 'property_locations.country_id', '=', 'countries.id')

    //                 ->when($country, function ($q) use ($country) {
    //                     $q->where('countries.name', $country);
    //                 })

    //                 ->when($continentId, function ($q) use ($continentId) {
    //                     $q->where('countries.continent_id', $continentId);
    //                 })

    //                 ->select(
    //                     'property_locations.id as location_id',
    //                     'cities.name as city_name',
    //                     'cities.description',
    //                     'cities.image_path',
    //                     DB::raw('COUNT(properties.id) as total_properties')
    //                 )
    //                 ->groupBy(
    //                     'property_locations.id',
    //                     'cities.name',
    //                     'cities.description',
    //                     'cities.image_path'
    //                 )
    //                 ->orderByDesc('total_properties');
    //         };

    //         // -----------------------------
    //         // 4️⃣ Primary query (country)
    //         // -----------------------------
    //         $query = $buildQuery($currentCountry);

    //         // -----------------------------
    //         // 5️⃣ Fallback → continent wise
    //         // -----------------------------
    //         if (!$query->exists()) {

    //             $continentId = DB::table('countries')
    //                 ->where('name', $currentCountry)
    //                 ->value('continent_id');

    //             if ($continentId) {
    //                 $query = $buildQuery(null, $continentId);
    //                 $currentCountry = null;
    //             }
    //         }

    //         // -----------------------------
    //         // 6️⃣ Pagination
    //         // -----------------------------
    //         $destinations = $query->paginate($perPage, ['*'], 'page', $page);

    //         // -----------------------------
    //         // 7️⃣ Attach properties per city
    //         // -----------------------------
    //         $destinations->getCollection()->transform(function ($city) use ($currentCountry, $continentId) {

    //             $properties = Property::with([
    //                     'country',
    //                     'photos',
    //                     'amenities',
    //                     'reviews.user',
    //                     'room_types',
    //                     'transports',
    //                     'locations',
    //                     'locations.city',
    //                     'locations.country',
    //                 ])
    //                 ->withCount('reviews')
    //                 ->withSum('reviews', 'rating')
    //                 ->where('location_id', $city->location_id)

    //                 ->when($currentCountry, function ($q) use ($currentCountry) {
    //                     $q->whereHas('locations.country', function ($c) use ($currentCountry) {
    //                         $c->where('name', $currentCountry);
    //                     });
    //                 })

    //                 ->when($continentId, function ($q) use ($continentId) {
    //                     $q->whereHas('locations.country', function ($c) use ($continentId) {
    //                         $c->where('continent_id', $continentId);
    //                     });
    //                 })

    //                 ->orderBy('base_price_per_night', 'ASC')
    //                 ->orderByDesc('id')
    //                 ->take(8)
    //                 ->get()
    //                 ->map(function ($property) {

    //                     $totalReviews = $property->reviews_count;
    //                     $totalRating  = $property->reviews_sum_rating ?? 0;

    //                     $property->rating_out_of_5 = $totalReviews > 0
    //                         ? round($totalRating / $totalReviews, 1)
    //                         : 0;

    //                     return $property;
    //                 });

    //             $city->properties = $properties;
    //             return $city;
    //         });

    //         // -----------------------------
    //         // 8️⃣ Response
    //         // -----------------------------
    //         return response()->json([
    //             'status'          => 'success',
    //             'current_country' => $currentCountry,
    //             'continent_id'    => $continentId,
    //             'pagination' => [
    //                 'current_page' => $destinations->currentPage(),
    //                 'per_page'     => $destinations->perPage(),
    //                 'total'        => $destinations->total(),
    //                 'last_page'    => $destinations->lastPage(),
    //             ],
    //             'data' => $destinations->items()
    //         ], 200);

    //     } catch (\Exception $e) {

    //         return response()->json([
    //             'status'  => 'error',
    //             'message' => $e->getMessage()
    //         ], 500);
    //     }
    // }

public function trendingDestinations(Request $request)
{
    try {

        // -----------------------------
        // 1️⃣ Detect current country
        // -----------------------------
        $currentCountry = $request->input('current_country');
        $continentId    = null;

        // -----------------------------
        // 2️⃣ Pagination
        // -----------------------------
        $page    = (int) $request->query('page', 1);
        $perPage = (int) $request->query('per_page', 6);

        // -----------------------------
        // 3️⃣ Query builder with continent join
        // -----------------------------
        $buildQuery = function ($country = null, $continentId = null) {
            return Property::query()
                ->join('property_locations', 'properties.location_id', '=', 'property_locations.id')
                ->join('cities', 'property_locations.city_id', '=', 'cities.id')
                ->join('countries', 'property_locations.country_id', '=', 'countries.id')
                ->leftJoin('continents', 'countries.continent_id', '=', 'continents.id')
                ->when($country, function ($q) use ($country) {
                    $q->where('countries.name', $country);
                })
                ->when($continentId, function ($q) use ($continentId) {
                    $q->where('countries.continent_id', $continentId);
                })
                ->select(
                    'property_locations.id as location_id',
                    'cities.name as city_name',
                    'cities.description',
                    'cities.image_path as city_image',
                    'countries.flag_path as country_image',
                    'continents.image_path as continent_image',
                    DB::raw('COUNT(properties.id) as total_properties')
                )
                ->groupBy(
                    'property_locations.id',
                    'cities.name',
                    'cities.description',
                    'cities.image_path',
                    'countries.flag_path',
                    'continents.image_path'
                )
                ->orderByDesc('total_properties');
        };

        // -----------------------------
        // 4️⃣ Primary query (country)
        // -----------------------------
        $query = $buildQuery($currentCountry);

        // -----------------------------
        // 5️⃣ Fallback → continent wise
        // -----------------------------
        if (!$query->exists()) {
            $continentId = DB::table('countries')
                ->where('name', $currentCountry)
                ->value('continent_id');

            if ($continentId) {
                $query = $buildQuery(null, $continentId);
                $currentCountry = null;
            }
        }

        // -----------------------------
        // 6️⃣ Pagination
        // -----------------------------
        $destinations = $query->paginate($perPage, ['*'], 'page', $page);

        // -----------------------------
        // 7️⃣ Attach best image + properties
        // -----------------------------
        $destinations->getCollection()->transform(function ($city) use ($currentCountry, $continentId) {

            // --- BEST IMAGE LOGIC ---
            $rawPath = $city->city_image ?: ($city->country_image ?: $city->continent_image);
            $city->image_path = $rawPath ? $rawPath : null;

            // Load properties (existing logic)
            $city->properties = Property::with([
                    'country',
                    'photos',
                    'amenities',
                    'reviews.user',
                    'room_types',
                    'transports',
                    'locations.city',
                    'locations.country',
                ])
                ->withCount('reviews')
                ->withSum('reviews', 'rating')
                ->where('location_id', $city->location_id)
                ->when($currentCountry, function ($q) use ($currentCountry) {
                    $q->whereHas('locations.country', function ($c) use ($currentCountry) {
                        $c->where('name', $currentCountry);
                    });
                })
                ->when($continentId, function ($q) use ($continentId) {
                    $q->whereHas('locations.country', function ($c) use ($continentId) {
                        $c->where('continent_id', $continentId);
                    });
                })
                ->orderBy('base_price_per_night', 'ASC')
                ->orderByDesc('id')
                ->take(8)
                ->get()
                ->map(function ($prop) {
                    $prop->rating_out_of_5 = $prop->reviews_count > 0
                        ? round($prop->reviews_sum_rating / $prop->reviews_count, 1)
                        : 0;
                    return $prop;
                });

            // Remove DB columns to keep response clean
            unset($city->city_image, $city->country_image, $city->continent_image);

            return $city;
        });

        // -----------------------------
        // 8️⃣ Response
        // -----------------------------
        return response()->json([
            'status' => 'success',
            'current_country' => $currentCountry,
            'continent_id' => $continentId,
            'pagination' => [
                'current_page' => $destinations->currentPage(),
                'per_page' => $destinations->perPage(),
                'total' => $destinations->total(),
                'last_page' => $destinations->lastPage(),
            ],
            'data' => $destinations->items()
        ], 200);

    } catch (\Exception $e) {
        return response()->json([
            'status'  => 'error',
            'message' => $e->getMessage()
        ], 500);
    }
}


    public function bestDeals(Request $request)
    {
        try {

            // -----------------------------
            // 1️⃣ Stay dates
            // -----------------------------
            $startDate = $request->query('check_in', now()->toDateString());
            $endDate   = $request->query('check_out', now()->addDays(2)->toDateString());

            // -----------------------------
            // 2️⃣ Pagination
            // -----------------------------
            $page    = (int) $request->query('page', 1);
            $perPage = (int) $request->query('per_page', 8);

            // -----------------------------
            // 3️⃣ Detect current country
            // -----------------------------
            $currentCountry = $request->input('current_country');

            // -----------------------------
            // 4️⃣ Query builder (same pattern)
            // -----------------------------
            $getDeals = function ($country = null, $continentId = null) use ($perPage, $page) {

                $deals = Property::where('status', 1)->with([
                        'country',
                        'photos',
                        'amenities',
                        'reviews.user',
                        'room_types',
                        'transports',
                        'locations',
                        'locations.city',
                        'locations.country',
                    ])
                    ->when($country, function ($q) use ($country) {
                        $q->whereHas('locations.country', function ($c) use ($country) {
                            $c->where('name', $country);
                        });
                    })
                    ->when($continentId, function ($q) use ($continentId) {
                        $q->whereHas('locations.country', function ($c) use ($continentId) {
                            $c->where('continent_id', $continentId);
                        });
                    })
                    ->whereNotNull('offer_price')
                    ->where('offer_price', '>', 0)
                    ->where('base_price_per_night', '>', 0)
                    ->whereColumn('base_price_per_night', '>', 'offer_price')
                    ->withCount('reviews')
                    ->withSum('reviews', 'rating')
                    ->orderByDesc('id')
                    ->paginate($perPage, ['*'], 'page', $page);

                // ⭐ Rating calculation
                $deals->getCollection()->transform(function ($property) {
                    $totalReviews = $property->reviews_count;
                    $totalRating  = $property->reviews_sum_rating ?? 0;

                    $property->rating_out_of_5 = $totalReviews > 0
                        ? round($totalRating / $totalReviews, 1)
                        : 0;

                    return $property;
                });

                return $deals;
            };

            // -----------------------------
            // 5️⃣ Primary fetch (country)
            // -----------------------------
            $deals = $getDeals($currentCountry);

            // -----------------------------
            // 6️⃣ Fallback (continent-wise)
            // -----------------------------
            if ($deals->isEmpty()) {

                $continentId = Country::where('name', $currentCountry)
                    ->value('continent_id');

                if ($continentId) {
                    $deals = $getDeals(null, $continentId);
                    $currentCountry = null; // now continent-based
                }
            }

            // -----------------------------
            // 7️⃣ Response
            // -----------------------------
            return response()->json([
                'status'          => 'success',
                'current_country' => $currentCountry,
                'title'           => 'Best Deals',
                'subtitle'        => "Save on stays for $startDate - $endDate",
                'stay_dates'      => [
                    'check_in'  => $startDate,
                    'check_out' => $endDate
                ],
                'pagination' => [
                    'current_page' => $deals->currentPage(),
                    'per_page'     => $deals->perPage(),
                    'total'        => $deals->total(),
                    'last_page'    => $deals->lastPage(),
                ],
                'data' => $deals->items()
            ], 200);

        } catch (\Exception $e) {
            return response()->json([
                'status'  => 'error',
                'message' => $e->getMessage()
            ], 500);
        }
    }



    public function popularWithTravelers(Request $request)
    {
        try {

            $perPage = $request->get('per_page', 10);

            // -----------------------------
            // 1️⃣ Detect current country
            // -----------------------------
            $currentCountry = $request->input('current_country');
            $continentId    = null;

            // -----------------------------
            // 🔁 Country → Continent fallback
            // -----------------------------
            $hasProperties = Property::whereHas('locations.country', function ($q) use ($currentCountry) {
                $q->where('name', $currentCountry);
            })->exists();

            if (!$hasProperties) {
                $continentId    = Country::where('name', $currentCountry)->value('continent_id');
                $currentCountry = null; // important
            }

            // -----------------------------
            // Common relationships
            // -----------------------------
            $propertyRelations = [
                'country',
                'photos',
                'amenities',
                'reviews.user',
                'room_types',
                'transports',
                'locations.city',
                'locations.country',
            ];

            // ---------------------------------
            // 1️⃣ Domestic Cities
            // ---------------------------------
            $domesticCities = Property::whereHas('locations.country', function ($q) use ($currentCountry, $continentId) {

                    if ($currentCountry) {
                        $q->where('name', $currentCountry);
                    }

                    if ($continentId) {
                        $q->where('continent_id', $continentId);
                    }

                })
                ->get()
                ->map(function ($item) use ($propertyRelations, $perPage, $currentCountry, $continentId) {

                    $properties = Property::with($propertyRelations)
                        ->withCount('reviews')
                        ->withSum('reviews', 'rating')
                        ->where('city', $item->city)
                        ->whereHas('locations.country', function ($q) use ($currentCountry, $continentId) {

                            if ($currentCountry) {
                                $q->where('name', $currentCountry);
                            }

                            if ($continentId) {
                                $q->where('continent_id', $continentId);
                            }

                        })
                        ->paginate($perPage);

                    $item->properties = $this->applyRating($properties);
                    return $item;
                });

            // ---------------------------------
            // 2️⃣ International Cities
            // ---------------------------------
            $internationalCities = Property::whereHas('locations.country', function ($q) use ($currentCountry, $continentId) {

                    if ($currentCountry) {
                        $q->where('name', '!=', $currentCountry);
                    }

                    if ($continentId) {
                        $q->where('continent_id', '!=', $continentId);
                    }

                })
                ->get()
                ->map(function ($item) use ($propertyRelations, $perPage, $currentCountry, $continentId) {

                    $properties = Property::with($propertyRelations)
                        ->withCount('reviews')
                        ->withSum('reviews', 'rating')
                        ->where('city', $item->city)
                        ->whereHas('locations.country', function ($q) use ($currentCountry, $continentId) {

                            if ($currentCountry) {
                                $q->where('name', '!=', $currentCountry);
                            }

                            if ($continentId) {
                                $q->where('continent_id', '!=', $continentId);
                            }

                        })
                        ->paginate($perPage);

                    $item->properties = $this->applyRating($properties);
                    return $item;
                });

            // ---------------------------------
            // 3️⃣ Regions
            // ---------------------------------
            // $regions = Property::join('property_locations as locations', 'properties.location_id', '=', 'locations.id')
            //     ->join('countries', 'locations.country_id', '=', 'countries.id')
            //     ->when($currentCountry, function ($q) use ($currentCountry) {
            //         $q->where('countries.name', $currentCountry);
            //     })
            //     ->when($continentId, function ($q) use ($continentId) {
            //         $q->where('countries.continent_id', $continentId);
            //     })
            //     ->selectRaw('locations.country_id, COUNT(*) as total_properties')
            //     ->groupBy('locations.country_id')
            //     ->orderByDesc('total_properties')
            //     ->get()
            //     ->map(function ($item) use ($propertyRelations, $perPage) {

            //         $item->country = Country::find($item->country_id);

            //         $properties = Property::with($propertyRelations)
            //             ->withCount('reviews')
            //             ->withSum('reviews', 'rating')
            //             ->whereHas('locations', function ($q) use ($item) {
            //                 $q->where('country_id', $item->country_id);
            //             })
            //             ->paginate($perPage);

            //         $item->properties = $this->applyRating($properties);
            //         return $item;
            //     });

            $regions = Property::join('property_locations as locations', 'properties.location_id', '=', 'locations.id')
				->join('countries', 'locations.country_id', '=', 'countries.id')
				->join('continents', 'countries.continent_id', '=', 'continents.id')
				->when($currentCountry, function ($q) use ($currentCountry) {
					$q->where('countries.name', $currentCountry);
				})
				->when($continentId, function ($q) use ($continentId) {
					$q->where('countries.continent_id', $continentId);
				})
				->selectRaw('
					locations.country_id,
					countries.continent_id,
					continents.name as continent_name,
					COUNT(properties.id) as total_properties
				')
				->groupBy(
					'locations.country_id',
					'countries.continent_id',
					'continents.name'
				)
				->orderByDesc('total_properties')
				->limit(15)
				->get()
				->map(function ($item) use ($propertyRelations, $perPage) {

					/* ---------------- Country Info ---------------- */
					$item->country = Country::find($item->country_id);

					/* ---------------- Continent Info ---------------- */
					$item->continent = [
						'id'   => $item->continent_id,
						'name' => $item->continent_name,
					];

					/* ---------------- Rating Wise Top 10 Properties ---------------- */
					$properties = Property::with($propertyRelations)
						->withCount('reviews')
						->withSum('reviews', 'rating')
						->whereHas('locations', function ($q) use ($item) {
							$q->where('country_id', $item->country_id);
						})
						->orderByRaw('(reviews_sum_rating / NULLIF(reviews_count, 0)) DESC')
						->limit(10)
						->paginate($perPage);

					$item->properties = $this->applyRating($properties);

					/* ---------------- Same Continent → Other Countries → Cities ---------------- */
					$item->continent_countries = Country::where('continent_id', $item->continent_id)
						->where('id', '!=', $item->country_id) // ❌ current country বাদ
						->with(['locations' => function ($q) {
							$q->select('id', 'country_id', 'city_id')
							  ->groupBy('city_id', 'country_id', 'id');
						}])
						->get()
						->map(function ($country) {
							return [
								'country_id'   => $country->id,
								'country_name' => $country->name,
								'cities'       => $country->locations->pluck('city_name')->unique()->values(),
							];
						});

					return $item;
				});


            // ---------------------------------
            // 4️⃣ Countries List (Random 10 countries per reload)
            // ---------------------------------
               $continentId = $continentId ?? Country::where('name', $currentCountry)->value('continent_id');

                $countries = Country::where('continent_id', $continentId)
                    ->when($currentCountry, function ($q) use ($currentCountry) {
                        $q->orderByRaw("name = ? DESC", [$currentCountry]);
                    })
                    ->limit(100)
                    ->get()
                    ->map(function ($country) use ($propertyRelations, $perPage) {

                        $properties = Property::with($propertyRelations)
                            ->withCount('reviews')
                            ->withSum('reviews', 'rating')
                            ->whereHas('locations', function ($q) use ($country) {
                                $q->where('country_id', $country->id);
                            })
                            ->paginate($perPage); // ✅ use paginate

                        $country->properties = $properties->isNotEmpty()
                            ? $this->applyRating($properties)
                            : [];

                        return $country;
                    });


            // ---------------------------------
            // 5️⃣ Places to Stay
            // ---------------------------------
            $placesToStay = Property::with(['photos', 'amenities', 'country'])
                ->withCount('reviews')
                ->withSum('reviews', 'rating')
                ->whereHas('locations.country', function ($q) use ($currentCountry, $continentId) {

                    if ($currentCountry) {
                        $q->where('name', $currentCountry);
                    }

                    if ($continentId) {
                        $q->where('continent_id', $continentId);
                    }

                })
                ->orderByDesc('id')
                ->paginate($perPage);

            $placesToStay = $this->applyRating($placesToStay);

            return response()->json([
                'status'          => 'success',
                'current_country' => $currentCountry,
                'continent_id'    => $continentId,
                'data' => [
                    'domestic_cities'      => $domesticCities,
                    'international_cities' => $internationalCities,
                    'regions'              => $regions,
                    'countries'            => $countries,
                    'places_to_stay'       => $placesToStay,
                ]
            ], 200);

        } catch (\Exception $e) {

            return response()->json([
                'status'  => 'error',
                'message' => $e->getMessage()
            ], 500);
        }
    }



    private function applyRating($paginator)
    {
        if (!$paginator || !$paginator->count()) {
            return $paginator;
        }

        $paginator->getCollection()->transform(function ($property) {

            $totalReviews = $property->reviews_count ?? 0;
            $totalRating  = $property->reviews_sum_rating ?? 0;

            $property->rating_out_of_5 = $totalReviews > 0
                ? round($totalRating / $totalReviews, 1)
                : 0;

            return $property;
        });

        return $paginator;
    }




    public function propertyFilter(Request $request)
    {
        try {
            // 1️⃣ Get search filters
            $locationId  = $request->query('location_id');
            $checkIn     = $request->query('check_in');
            $checkOut    = $request->query('check_out');
            $adult       = (int) $request->query('adult');
            $child       = (int) $request->query('child');
            $totalGuests = $adult + $child;

            // 2️⃣ Pagination
            $page    = (int) $request->query('page', 1);
            $perPage = (int) $request->query('per_page', 9);

            // 3️⃣ Base query with relations (KEEP AS QUERY)
            $query = Property::with([
                    'country',
                    'photos',
                    'amenities',
                    'reviews.user',
                    'room_types',
                    'transports',
                    'locations',
                    'locations.city',
                    'locations.country',
                ])
                ->withCount('reviews')
                ->withSum('reviews', 'rating');

            // 4️⃣ Filter by location
            if ($locationId) {
                $query->where('location_id', $locationId);
            }

            // // 5️⃣ Filter by guest capacity (adult + child)
            if ($totalGuests > 0) {
                $query->whereRaw('(adult + child) >= ?', [$totalGuests]);
            }

            // // 6️⃣ Filter by check-in/check-out date range
            if ($checkIn && $checkOut) {
                $query->where(function ($q) use ($checkIn, $checkOut) {
                    $q->whereDate('check_in_date', '<=', $checkOut)
                    ->whereDate('check_out_date', '>=', $checkIn);
                });
            } elseif ($checkIn) {
                $query->whereDate('check_in_date', '<=', $checkIn);
            } elseif ($checkOut) {
                $query->whereDate('check_out_date', '>=', $checkOut);
            }

            // 7️⃣ Pagination (EXECUTE QUERY HERE)
            $properties = $query
                ->orderBy('id', 'DESC')
                ->paginate($perPage, ['*'], 'page', $page);

            // 8️⃣ Rating calculation AFTER pagination
            $properties->getCollection()->transform(function ($property) {
                $totalReviews = $property->reviews_count;
                $totalRating  = $property->reviews_sum_rating ?? 0;

                $property->rating_out_of_5 = $totalReviews > 0
                    ? round($totalRating / $totalReviews, 1)
                    : 0;

                return $property;
            });

            // 9️⃣ Response
            return response()->json([
                'status'  => 'success',
                'filters' => [
                    'location_id'  => $locationId,
                    'check_in'     => $checkIn,
                    'check_out'    => $checkOut,
                    'adult'        => $adult,
                    'child'        => $child,
                    'total_guests' => $totalGuests,
                    'page'         => $page,
                    'per_page'     => $perPage
                ],
                'data' => $properties
            ], 200);

        } catch (\Exception $e) {
            return response()->json([
                'status'  => 'error',
                'message' => $e->getMessage()
            ], 500);
        }
    }

        public function propertyUpdate(Request $request)
    {
        $user = auth()->user();
        // dd($user);
        $host_status = Host::where('user_id', $user->id)->value('verify_status');

        if ($host_status != 1) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Your Host account is not Verified yet. Please contact support.'
            ], 403);
        }
        // dd($request->all());
        DB::beginTransaction();

        try {
            $id = $request->input('id', null);

            $property = Property::withoutGlobalScope('active')
                ->with(['amenities', 'photos'])
                ->where('id', $id)
                ->where('created_by', auth()->id())
                ->first();

            if (!$property) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Property not found.'
                ], 404);
            }

            // -----------------------------
            // Latitude & Longitude
            // -----------------------------
            $latitude = null;
            $longitude = null;

            if ($request->map_location) {
                $parts = explode(',', $request->map_location);

                if (
                    count($parts) !== 2
                    || !is_numeric(trim($parts[0]))
                    || !is_numeric(trim($parts[1]))
                    || trim($parts[0]) < -90 || trim($parts[0]) > 90
                    || trim($parts[1]) < -180 || trim($parts[1]) > 180
                ) {
                    return response()->json([
                        'status'  => 'error',
                        'message' => 'Invalid Map Location. Please provide a valid format: Latitude, Longitude (e.g., 23.8103, 90.4125).'
                    ], 422);
                }

                [$latitude, $longitude] = array_map('trim', $parts);
            }

            // -----------------------------
            // Main property data
            // -----------------------------
            $propertyData = $request->only([
                'property_name',
                'property_type_id',
                'star_rating_id',
                'description',
                'street_address',
                'city',
                'state_or_province',
                'postal_code',
                'additional_directions',
                'base_price_per_night',
                'currency_id',
                'minimum_stay_nights',
                'maximum_stay_nights',
                'enable_instant_booking',
                'cancellation_policy_id',
                'offer_enable',
                'offer_price',
                'location_id',
                'country_id',
                'offer_id',
                'seo_description',
                'has_room_pricing'
            ]);

            $propertyData = array_merge($propertyData, [
                'check_in_time'  => $request->check_in_time ?? $property->check_in_time,
                'check_out_time' => $request->check_out_time ?? $property->check_out_time,
                'check_in_date'  => $request->check_in_date ?? $property->check_in_date,
                'check_out_date' => $request->check_out_date ?? $property->check_out_date,
                'map_location'   => $request->map_location ?? $property->map_location,
                'latitude'       => $latitude ?? $property->latitude,
                'longitude'      => $longitude ?? $property->longitude,
                'adult'          => $request->adult ?? $property->adult,
                'child'          => $request->child ?? $property->child,
            ]);

            // -----------------------------
            // Update main property
            // -----------------------------
            $switchingToRoomPricing = $request->has('has_room_pricing')
                && $request->has_room_pricing == 1
                && $property->has_room_pricing == 0;

            $switchingToSinglePricing = $request->has('has_room_pricing')
                && $request->has_room_pricing == 0
                && $property->has_room_pricing == 1;

            if ($switchingToRoomPricing) {
                $propertyData['base_price_per_night'] = null;
                $propertyData['offer_enable']         = 0;
                $propertyData['offer_price']          = null;
            }

            if ($switchingToSinglePricing) {
                // Delete all existing rooms when switching back to single pricing
                $existingRooms = PropertyRoomType::where('property_id', $property->id)->get();
                foreach ($existingRooms as $existingRoom) {
                    // Delete room photos from storage
                    foreach ($existingRoom->photos as $photo) {
                        Storage::disk('public')->delete($photo->path);
                    }
                    // Delete room amenities, photos, then room
                    DB::table('property_room_amenity')->where('property_room_type_id', $existingRoom->id)->delete();
                    PropertyRoomPhoto::where('property_room_type_id', $existingRoom->id)->delete();
                    $existingRoom->delete();
                }
            }
            $property->update($propertyData);

            // -----------------------------
            // Update Amenities
            // -----------------------------
            if ($request->has('amenities_and_facilities')) {
                $amenities = $request->amenities_and_facilities;

                if (is_string($amenities)) {
                    $amenities = json_decode($amenities, true);
                }

                if (!is_array($amenities)) {
                    return response()->json([
                        'status' => 'error',
                        'message' => 'Amenities must be an array'
                    ], 422);
                }

                PropertyAmenity::where('property_id', $property->id)->delete();

                $data = array_map(function ($id) use ($property) {
                    return [
                        'property_id' => $property->id,
                        'amenity_and_facility_id' => $id,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ];
                }, $amenities);

                PropertyAmenity::insert($data);
            }

            // -----------------------------
            // Delete removed photos
            // -----------------------------
            $deletedPhotos = $request->input('deleted_photos', []);
            if (!empty($deletedPhotos)) {
                $oldPhotos = PropertyPhoto::whereIn('id', $request->deleted_photo_ids)->get();

                foreach ($oldPhotos as $old) {
                    Storage::disk('public')->delete($old->path);
                }
                PropertyPhoto::whereIn('id', $deletedPhotos)->delete();
            }

            // -----------------------------
            // Insert newly uploaded photos
            // -----------------------------
            // if ($request->hasFile('photos')) {
            //     foreach ($request->file('photos') as $image) {
            //         $path = $image->store('property_draft', 'public');
            //
            //         PropertyPhoto::create([
            //             'property_id' => $property->id,
            //             'path'        => $path,
            //             'cover'       => 0,
            //         ]);
            //     }
            // }
            if (!empty($request->photos)) {

                foreach ($request->photos as $photo) {

                    // Existing image → update rank + cover
                    if (!empty($photo['id'])) {
                        PropertyPhoto::where('id', $photo['id'])->update([
                            'rank'  => $photo['rank'] ?? null,
                            'cover' => $photo['cover'] ?? 0,
                        ]);
                    }

                    // New upload → insert
                    elseif (isset($photo['image'])) {
                        $path = $photo['image']->store('property', 'public');

                        PropertyPhoto::create([
                            'property_id' => $property->id,
                            'path'        => $path,
                            'rank'        => $photo['rank'] ?? null,
                            'cover'       => $photo['cover'] ?? 0,
                        ]);
                    }
                }
            }


            $coverExists = PropertyPhoto::where('property_id', $property->id)
                ->where('cover', 1)
                ->exists();

            if (!$coverExists) {
                $firstPhoto = PropertyPhoto::where('property_id', $property->id)->first();
                if ($firstPhoto) {
                    $firstPhoto->update(['cover' => 1]);
                }
            }

    if ($property->has_room_pricing && $request->has('rooms')) {
        $rooms     = $request->input('rooms', []);
        $roomFiles = $request->file('rooms', []);

        $submittedRoomIds = [];

        foreach ($rooms as $index => $roomData) {
            if (isset($roomFiles[$index]['photos'])) {
                $roomData['photos'] = $roomFiles[$index]['photos'];
            }

            if (!empty($roomData['id'])) {
                $submittedRoomIds[] = $roomData['id'];

                $room = PropertyRoomType::where('id', $roomData['id'])
                    ->where('property_id', $property->id)
                    ->first();

                if ($room) {
                    $room->update([
                        'room_type_id'         => $roomData['room_type_id']         ?? $room->room_type_id,
                        'room_name'            => $roomData['room_name']            ?? $room->room_name,
                        'description'          => $roomData['description']          ?? $room->description,
                        'total_rooms'          => $roomData['total_rooms']          ?? $room->total_rooms,
                        'max_adults'           => $roomData['max_adults']           ?? $room->max_adults,
                        'max_children'         => $roomData['max_children']         ?? $room->max_children,
                        'base_price_per_night' => $roomData['base_price_per_night'] ?? $room->base_price_per_night,
                        'offer_enable'         => $roomData['offer_enable']         ?? $room->offer_enable,
                        'offer_price'          => $roomData['offer_price']          ?? $room->offer_price,
                        'updated_by'           => auth()->id(),
                    ]);

                    if (isset($roomData['amenities'])) {
                        $amenities = is_string($roomData['amenities'])
                            ? json_decode($roomData['amenities'], true)
                            : $roomData['amenities'];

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

                    $deletedRoomPhotos = $roomData['deleted_photos'] ?? [];
                    if (!empty($deletedRoomPhotos)) {
                        $oldRoomPhotos = PropertyRoomPhoto::whereIn('id', $deletedRoomPhotos)->get();
                        foreach ($oldRoomPhotos as $old) {
                            Storage::disk('public')->delete($old->path);
                        }
                        PropertyRoomPhoto::whereIn('id', $deletedRoomPhotos)->delete();
                    }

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
                }

            } else {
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

                $submittedRoomIds[] = $room->id;

                if (!empty($roomData['amenities'])) {
                    $amenities = is_string($roomData['amenities'])
                        ? json_decode($roomData['amenities'], true)
                        : $roomData['amenities'];

                    foreach ($amenities as $amenityId) {
                        DB::table('property_room_amenity')->insert([
                            'property_room_type_id'   => $room->id,
                            'amenity_and_facility_id' => $amenityId,
                        ]);
                    }
                }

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
            }
        }

        // ✅ Only delete rooms not in submitted list
        if (!empty($submittedRoomIds)) {
            $roomsToDelete = PropertyRoomType::where('property_id', $property->id)
                ->whereNotIn('id', $submittedRoomIds)
                ->get();

            foreach ($roomsToDelete as $roomToDelete) {
                foreach ($roomToDelete->photos as $photo) {
                    Storage::disk('public')->delete($photo->path);
                }
                DB::table('property_room_amenity')->where('property_room_type_id', $roomToDelete->id)->delete();
                PropertyRoomPhoto::where('property_room_type_id', $roomToDelete->id)->delete();
                $roomToDelete->delete();
            }
        }

        // ✅ Auto update lowest room price
        $lowestPrice = PropertyRoomType::where('property_id', $property->id)
            ->where('status', 1)
            ->min('base_price_per_night');

        $property->update(['base_price_per_night' => $lowestPrice]);
    }

    DB::commit();

            return response()->json([
                'status'  => 'success',
                'message' => 'Property updated successfully.'
            ], 200);

        } catch (\Exception $e) {
            DB::rollback();
            return response()->json([
                'status'  => 'error',
                'message' => $e->getMessage()
            ], 500);
        }
    }

// public function propertyUpdate(Request $request)
// {
//     $user = auth()->user();
//     // dd($user);
//     $host_status = Host::where('user_id', $user->id)->value('verify_status');

//     if ($host_status != 1) {
//         return response()->json([
//             'status'  => 'error',
//             'message' => 'Your Host account is not Verified yet. Please contact support.'
//         ], 403);
//     }
//     // dd($request->all());
//     DB::beginTransaction();

//     try {
//         $id = $request->input('id', null);

//         $property = Property::withoutGlobalScope('active')
//             ->with(['amenities', 'photos'])
//             ->where('id', $id)
//             ->where('created_by', auth()->id())
//             ->first();

//         if (!$property) {
//             return response()->json([
//                 'status' => 'error',
//                 'message' => 'Property not found.'
//             ], 404);
//         }

//         // -----------------------------
//         // Latitude & Longitude
//         // -----------------------------
//         $latitude = null;
//         $longitude = null;

//         if ($request->map_location) {
//             $parts = explode(',', $request->map_location);

//             if (
//                 count($parts) !== 2
//                 || !is_numeric(trim($parts[0]))
//                 || !is_numeric(trim($parts[1]))
//                 || trim($parts[0]) < -90 || trim($parts[0]) > 90
//                 || trim($parts[1]) < -180 || trim($parts[1]) > 180
//             ) {
//                 return response()->json([
//                     'status'  => 'error',
//                     'message' => 'Invalid Map Location. Please provide a valid format: Latitude, Longitude (e.g., 23.8103, 90.4125).'
//                 ], 422);
//             }

//             [$latitude, $longitude] = array_map('trim', $parts);
//         }

//         // -----------------------------
//         // Main property data
//         // -----------------------------
//         $propertyData = $request->only([
//             'property_name',
//             'property_type_id',
//             'star_rating_id',
//             'description',
//             'street_address',
//             'city',
//             'state_or_province',
//             'postal_code',
//             'additional_directions',
//             'base_price_per_night',
//             'currency_id',
//             'minimum_stay_nights',
//             'maximum_stay_nights',
//             'enable_instant_booking',
//             'cancellation_policy_id',
//             'offer_enable',
//             'offer_price',
//             'location_id',
//             'country_id',
//             'offer_id',
//             'seo_description',
//         ]);

//         $propertyData = array_merge($propertyData, [
//             'check_in_time'  => $request->check_in_time ?? $property->check_in_time,
//             'check_out_time' => $request->check_out_time ?? $property->check_out_time,
//             'check_in_date'  => $request->check_in_date ?? $property->check_in_date,
//             'check_out_date' => $request->check_out_date ?? $property->check_out_date,
//             'map_location'   => $request->map_location ?? $property->map_location,
//             'latitude'       => $latitude ?? $property->latitude,
//             'longitude'      => $longitude ?? $property->longitude,
//             'adult'          => $request->adult ?? $property->adult,
//             'child'          => $request->child ?? $property->child,
//         ]);

//         // -----------------------------
//         // Update main property
//         // -----------------------------
//         $property->update($propertyData);

//         // -----------------------------
//         // Update Amenities
//         // -----------------------------
//         if ($request->has('amenities_and_facilities')) {
//             $amenities = $request->amenities_and_facilities;

//             if (is_string($amenities)) {
//                 $amenities = json_decode($amenities, true);
//             }

//             if (!is_array($amenities)) {
//                 return response()->json([
//                     'status' => 'error',
//                     'message' => 'Amenities must be an array'
//                 ], 422);
//             }

//             PropertyAmenity::where('property_id', $property->id)->delete();

//             $data = array_map(function ($id) use ($property) {
//                 return [
//                     'property_id' => $property->id,
//                     'amenity_and_facility_id' => $id,
//                     'created_at' => now(),
//                     'updated_at' => now(),
//                 ];
//             }, $amenities);

//             PropertyAmenity::insert($data);
//         }

//         // -----------------------------
//         // Delete removed photos
//         // -----------------------------
//         $deletedPhotos = $request->input('deleted_photos', []);
//         if (!empty($deletedPhotos)) {
//             $oldPhotos = PropertyPhoto::whereIn('id', $request->deleted_photo_ids)->get();

//             foreach ($oldPhotos as $old) {
//                 Storage::disk('public')->delete($old->path);
//             }
//             PropertyPhoto::whereIn('id', $deletedPhotos)->delete();
//         }

//         // -----------------------------
//         // Insert newly uploaded photos
//         // -----------------------------
//         // if ($request->hasFile('photos')) {
//         //     foreach ($request->file('photos') as $image) {
//         //         $path = $image->store('property_draft', 'public');
//         //
//         //         PropertyPhoto::create([
//         //             'property_id' => $property->id,
//         //             'path'        => $path,
//         //             'cover'       => 0,
//         //         ]);
//         //     }
//         // }
//         if (!empty($request->photos)) {

//             foreach ($request->photos as $photo) {

//                 // Existing image → update rank + cover
//                 if (!empty($photo['id'])) {
//                     PropertyPhoto::where('id', $photo['id'])->update([
//                         'rank'  => $photo['rank'] ?? null,
//                         'cover' => $photo['cover'] ?? 0,
//                     ]);
//                 }

//                 // New upload → insert
//                 elseif (isset($photo['image'])) {
//                     $path = $photo['image']->store('property', 'public');

//                     PropertyPhoto::create([
//                         'property_id' => $property->id,
//                         'path'        => $path,
//                         'rank'        => $photo['rank'] ?? null,
//                         'cover'       => $photo['cover'] ?? 0,
//                     ]);
//                 }
//             }
//         }


//         $coverExists = PropertyPhoto::where('property_id', $property->id)
//             ->where('cover', 1)
//             ->exists();

//         if (!$coverExists) {
//             $firstPhoto = PropertyPhoto::where('property_id', $property->id)->first();
//             if ($firstPhoto) {
//                 $firstPhoto->update(['cover' => 1]);
//             }
//         }

//         DB::commit();

//         return response()->json([
//             'status'  => 'success',
//             'message' => 'Property updated successfully.',
//             'data'    => $property->fresh(['amenities', 'photos'])
//         ], 200);

//     } catch (\Exception $e) {
//         DB::rollback();
//         return response()->json([
//             'status'  => 'error',
//             'message' => $e->getMessage()
//         ], 500);
//     }
// }

    



    public function popularCities(Request $request)
	{

		$currentCountry = $request->input('current_country');

		$getCities = function ($country = null, $continentId = null) {

			return City::when($country, function ($query) use ($country) {
					$query->whereHas('locations.country', function ($q) use ($country) {
						$q->where('name', $country);
					});
				})
				->when($continentId, function ($query) use ($continentId) {
					$query->whereHas('locations.country', function ($q) use ($continentId) {
						$q->where('continent_id', $continentId);
					});
				})
				->with([
					'locations' => function ($q) use ($country, $continentId) {
						$q->when($country, function ($q2) use ($country) {
								$q2->whereHas('country', function ($c) use ($country) {
									$c->where('name', $country);
								});
							})
							->when($continentId, function ($q2) use ($continentId) {
								$q2->whereHas('country', function ($c) use ($continentId) {
									$c->where('continent_id', $continentId);
								});
							})
							->select('id', 'city_id', 'image', 'details', 'country_id')
							->with([
								'country:id,name,continent_id',
								'country.continent:id,name,image_path'
							]);
					}
				])
				->withCount([
					'locations as total_properties' => function ($q) use ($country, $continentId) {
						$q->when($country, function ($q2) use ($country) {
								$q2->whereHas('country', function ($c) use ($country) {
									$c->where('name', $country);
								});
							})
							->when($continentId, function ($q2) use ($continentId) {
								$q2->whereHas('country', function ($c) use ($continentId) {
									$c->where('continent_id', $continentId);
								});
							});
					}
				])
				->orderByDesc('total_properties')
				->take(8)
				->get()
				->map(function ($city) {

					$location  = $city->locations->first();
					$country   = $location?->country;
					$continent = $country?->continent;
					if (!empty($location?->image)) {
						$imagePath = asset('storage/' . $location->image);
					} elseif (!empty($continent?->image_path)) {
						$imagePath = asset('storage/' . $continent->image_path);
					} else {
						$imagePath = null;
					}

					return [
						'city_id'          => $city->id,
						'city_name'        => $city->name,
						'country_name'     => $country?->name,
						'country_id'     => $country?->id,
						'locationid'      => $location?->id,
						'description'      => $location?->details,
						'image_path'       => $imagePath,
						'total_properties' => $city->total_properties,
					];
				});
		};

		$cities = $getCities($currentCountry);

		if ($cities->isEmpty()) {
			$continentId = Country::where('name', $currentCountry)
				->value('continent_id') ?? 1;

			$cities = $getCities(null, $continentId);
			$currentCountry = null;
		}

		return response()->json([
			'status'          => 'success',
			'current_country' => $currentCountry,
			'data'            => $cities
		], 200);
	}




public function propertyStatistics(Request $request)
{
    try {

        $cityId = $request->city_id;

        // ------------------------------------------
        // 1️⃣ Get Search Filters
        // ------------------------------------------
        $currentCountry = $request->input('current_country');
        $locationId     = $request->query('location_id');
        $filterLocation = $request->query('location');
        $checkIn        = $request->query('check_in');
        $checkOut       = $request->query('check_out');

        $adult          = (int) $request->query('adult', 0);
        $child          = (int) $request->query('child', 0);
        $totalGuests    = $adult + $child;

        $starRating     = $request->query('star_rating');
        $propertyType   = $request->query('property_type');
        $offer          = $request->query('offer');

        // ------------------------------------------
        // Default Country Condition
        // ------------------------------------------
        $useCountryDefault = !$cityId && !$locationId && !$filterLocation && $currentCountry;

        // ------------------------------------------
        // 2️⃣ Pagination Setup
        // ------------------------------------------
        $page    = (int) $request->query('page', 1);
        $perPage = (int) $request->query('per_page', 9);

        // ------------------------------------------
        // 3️⃣ Total Properties
        // ------------------------------------------
        $total_properties = Property::query()

            ->when($cityId, fn($q) => $q->where('location_id', $cityId))
            ->when($locationId, fn($q) => $q->where('location_id', $locationId))
            ->when($filterLocation, fn($q) => $q->where('location_id', $filterLocation))
            ->when($useCountryDefault, fn($q) => $q->where('country_id', $currentCountry))

            ->when($starRating, fn($q) => $q->where('star_rating_id', $starRating))
            ->when($propertyType, fn($q) => $q->where('property_type_id', $propertyType))
            ->when($offer == 1, fn($q) => $q->whereNotNull('offer_price'))
            ->when($offer == 2, fn($q) => $q->whereNull('offer_price'))

            ->count();

        // ------------------------------------------
        // 4️⃣ Location Wise Total
        // ------------------------------------------
        $location_wise = Property::select('location_id', DB::raw('COUNT(*) as total'))
            ->with('locations')

            ->when($cityId, fn($q) => $q->where('location_id', $cityId))
            ->when($useCountryDefault, fn($q) => $q->where('country_id', $currentCountry))

            ->groupBy('location_id')
            ->get()
            ->map(function ($item) {
                return [
                    'location_id' => $item->location_id,
                    'total'       => $item->total,
                    'location'    => $item->locations
                ];
            });

        // ------------------------------------------
        // 5️⃣ Offer Wise Total
        // ------------------------------------------
        $offer_wise = Property::select('offer_id', DB::raw('COUNT(*) as total'))
            ->with('offers:id,title')

            ->when($cityId, fn($q) => $q->where('location_id', $cityId))
            ->when($useCountryDefault, fn($q) => $q->where('country_id', $currentCountry))

            ->whereNotNull('offer_id')
            ->groupBy('offer_id')
            ->get()
            ->map(function ($item) {
                return [
                    'offer_id'   => $item->offer_id,
                    'offer_name' => $item->offers->title ?? null,
                    'total'      => $item->total,
                ];
            });

        // ------------------------------------------
        // 6️⃣ Star Rating Wise Total
        // ------------------------------------------
        $star_rating_wise = Property::select('star_rating_id', DB::raw('COUNT(*) as total'))
            ->with('starRating')
            ->when($useCountryDefault, fn($q) => $q->where('country_id', $currentCountry))
            ->groupBy('star_rating_id')
            ->get()
            ->map(function ($item) {
                return [
                    'star_rating_id' => $item->star_rating_id,
                    'total'          => $item->total,
                    'star_rating'    => $item->starRating
                ];
            });

        // ------------------------------------------
        // 7️⃣ Property Type Wise Total
        // ------------------------------------------
        $property_type_wise = Property::select('property_type_id', DB::raw('COUNT(*) as total'))
            ->with('propertyType')
            ->when($useCountryDefault, fn($q) => $q->where('country_id', $currentCountry))
            ->groupBy('property_type_id')
            ->get()
            ->map(function ($item) {
                return [
                    'id'    => $item->property_type_id,
                    'type'  => $item->propertyType->name ?? null,
                    'total' => $item->total
                ];
            });

        // ------------------------------------------
        // 8️⃣ Details Query
        // ------------------------------------------
        $query = Property::with([
                'country',
                'photos',
                'currency',
                'amenities',
                'reviews.user',
                'room_types',
                'transports',
                'locations',
                'locations.city',
                'locations.country',
            ])
            ->withCount('reviews')
            ->withSum('reviews', 'rating');

        $query->when($cityId, fn($q) => $q->where('location_id', $cityId))
              ->when($locationId, fn($q) => $q->where('location_id', $locationId))
              ->when($filterLocation, fn($q) => $q->where('location_id', $filterLocation))
              ->when($useCountryDefault, fn($q) => $q->where('country_id', $currentCountry))

              ->when($starRating, fn($q) => $q->where('star_rating_id', $starRating))
              ->when($propertyType, fn($q) => $q->where('property_type_id', $propertyType))
              ->when($offer == 1, fn($q) => $q->whereNotNull('offer_price'))
              ->when($offer == 2, fn($q) => $q->whereNull('offer_price'));

        // Guest filter
        if ($totalGuests > 0) {
            $query->whereRaw('(adult + child) >= ?', [$totalGuests]);
        }

        // Date filter
        if ($checkIn && $checkOut) {
            $query->where(function ($q) use ($checkIn, $checkOut) {
                $q->whereDate('check_in_date', '<=', $checkOut)
                  ->whereDate('check_out_date', '>=', $checkIn);
            });
        }

        $details = $query
            ->orderBy('base_price_per_night', 'ASC')
            ->orderBy('id', 'DESC')
            ->paginate($perPage, ['*'], 'page', $page);

        // Rating calculation
        $details->getCollection()->transform(function ($property) {
            $totalReviews = $property->reviews_count;
            $totalRating  = $property->reviews_sum_rating ?? 0;

            $property->rating_out_of_5 = $totalReviews > 0
                ? round($totalRating / $totalReviews, 1)
                : 0;

            return $property;
        });

        // ------------------------------------------
        // 9️⃣ Fallback (continent-wise)
        // ওই country-তে property না থাকলে → same continent এর property দেখাবে
        // Property → location_id → locations.country_id → country.continent_id
        // ------------------------------------------
        $fallbackUsed = null;

        if ($details->isEmpty() && $currentCountry) {

            $continentId = Country::where('name', $currentCountry)->value('continent_id');

            if ($continentId) {

                $fallbackUsed   = 'continent';
                $currentCountry = null; // now continent-based

                // Continent scope helper
                $continentScope = function ($q) use ($continentId) {
                    $q->whereHas('locations', function ($q2) use ($continentId) {
                        $q2->whereHas('country', function ($q3) use ($continentId) {
                            $q3->where('continent_id', $continentId);
                        });
                    });
                };

                // Re-query: Total Properties
                $total_properties = Property::query()
                    ->when($cityId, fn($q) => $q->where('location_id', $cityId))
                    ->when($locationId, fn($q) => $q->where('location_id', $locationId))
                    ->when($filterLocation, fn($q) => $q->where('location_id', $filterLocation))
                    ->when($starRating, fn($q) => $q->where('star_rating_id', $starRating))
                    ->when($propertyType, fn($q) => $q->where('property_type_id', $propertyType))
                    ->when($offer == 1, fn($q) => $q->whereNotNull('offer_price'))
                    ->when($offer == 2, fn($q) => $q->whereNull('offer_price'))
                    ->tap($continentScope)
                    ->count();

                // Re-query: Location Wise
                $location_wise = Property::select('location_id', DB::raw('COUNT(*) as total'))
                    ->with('locations')
                    ->when($cityId, fn($q) => $q->where('location_id', $cityId))
                    ->tap($continentScope)
                    ->groupBy('location_id')
                    ->get()
                    ->map(function ($item) {
                        return [
                            'location_id' => $item->location_id,
                            'total'       => $item->total,
                            'location'    => $item->locations
                        ];
                    });

                // Re-query: Offer Wise
                $offer_wise = Property::select('offer_id', DB::raw('COUNT(*) as total'))
                    ->with('offers:id,title')
                    ->when($cityId, fn($q) => $q->where('location_id', $cityId))
                    ->whereNotNull('offer_id')
                    ->tap($continentScope)
                    ->groupBy('offer_id')
                    ->get()
                    ->map(function ($item) {
                        return [
                            'offer_id'   => $item->offer_id,
                            'offer_name' => $item->offers->title ?? null,
                            'total'      => $item->total,
                        ];
                    });

                // Re-query: Star Rating Wise
                $star_rating_wise = Property::select('star_rating_id', DB::raw('COUNT(*) as total'))
                    ->with('starRating')
                    ->tap($continentScope)
                    ->groupBy('star_rating_id')
                    ->get()
                    ->map(function ($item) {
                        return [
                            'star_rating_id' => $item->star_rating_id,
                            'total'          => $item->total,
                            'star_rating'    => $item->starRating
                        ];
                    });

                // Re-query: Property Type Wise
                $property_type_wise = Property::select('property_type_id', DB::raw('COUNT(*) as total'))
                    ->with('propertyType')
                    ->tap($continentScope)
                    ->groupBy('property_type_id')
                    ->get()
                    ->map(function ($item) {
                        return [
                            'id'    => $item->property_type_id,
                            'type'  => $item->propertyType->name ?? null,
                            'total' => $item->total
                        ];
                    });

                // Re-query: Details
                $fallbackQuery = Property::with([
                        'country',
                        'photos',
                        'currency',
                        'amenities',
                        'reviews.user',
                        'room_types',
                        'transports',
                        'locations',
                        'locations.city',
                        'locations.country',
                    ])
                    ->withCount('reviews')
                    ->withSum('reviews', 'rating')
                    ->when($cityId, fn($q) => $q->where('location_id', $cityId))
                    ->when($locationId, fn($q) => $q->where('location_id', $locationId))
                    ->when($filterLocation, fn($q) => $q->where('location_id', $filterLocation))
                    ->when($starRating, fn($q) => $q->where('star_rating_id', $starRating))
                    ->when($propertyType, fn($q) => $q->where('property_type_id', $propertyType))
                    ->when($offer == 1, fn($q) => $q->whereNotNull('offer_price'))
                    ->when($offer == 2, fn($q) => $q->whereNull('offer_price'))
                    ->tap($continentScope);

                if ($totalGuests > 0) {
                    $fallbackQuery->whereRaw('(adult + child) >= ?', [$totalGuests]);
                }

                if ($checkIn && $checkOut) {
                    $fallbackQuery->where(function ($q) use ($checkIn, $checkOut) {
                        $q->whereDate('check_in_date', '<=', $checkOut)
                          ->whereDate('check_out_date', '>=', $checkIn);
                    });
                }

                $details = $fallbackQuery
                    ->orderBy('base_price_per_night', 'ASC')
                    ->orderBy('id', 'DESC')
                    ->paginate($perPage, ['*'], 'page', $page);

                $details->getCollection()->transform(function ($property) {
                    $totalReviews = $property->reviews_count;
                    $totalRating  = $property->reviews_sum_rating ?? 0;

                    $property->rating_out_of_5 = $totalReviews > 0
                        ? round($totalRating / $totalReviews, 1)
                        : 0;

                    return $property;
                });
            }
        }

        // ------------------------------------------
        // Final Response
        // ------------------------------------------
        return response()->json([
            'status'             => 'success',
           // 'current_country'    => $currentCountry,
            //'fallback_used'      => $fallbackUsed,
            'total_properties'   => $total_properties,
            'location_wise'      => $location_wise,
            'offer_wise'         => $offer_wise,
            'star_rating_wise'   => $star_rating_wise,
            'property_type_wise' => $property_type_wise,

            'details' => [
                'data'         => $details->items(),
                'current_page' => $details->currentPage(),
                'last_page'    => $details->lastPage(),
                'per_page'     => $details->perPage(),
                'total'        => $details->total(),
                'has_next'     => $details->hasMorePages(),
                'has_prev'     => $details->currentPage() > 1
            ]

        ], 200);

    } catch (\Exception $e) {
        return response()->json([
            'status'  => 'error',
            'message' => $e->getMessage()
        ], 500);
    }
}

    // public function store(Request $request)
    // {
    //     DB::beginTransaction();

    //     try {
    //         // Amenities decode
    //         $amenities_ids = [];
    //         if ($request->has('amenities')) {
    //             $amenities_ids = is_string($request->amenities)
    //                 ? json_decode($request->amenities, true)
    //                 : $request->amenities;
    //         }

    //         // Create property
    //         $property = Property::create([
    //             'property_name' => $request->property_name,
    //             'property_type_id' => $request->property_type_id,
    //             'star_rating_id' => $request->star_rating_id,
    //             'description' => $request->description,
    //             'street_address' => $request->street_address,
    //             'city' => $request->city,
    //             'state_or_province' => $request->state_or_province,
    //             'postal_code' => $request->postal_code,
    //             'country_id' => $request->country_id,
    //             'additional_directions' => $request->additional_directions,
    //             'base_price_per_night' => $request->base_price_per_night,
    //             'currency_id' => $request->currency_id,
    //             'minimum_stay_nights' => $request->minimum_stay_nights,
    //             'maximum_stay_nights' => $request->maximum_stay_nights,
    //             'enable_instant_booking' => $request->enable_instant_booking,
    //             'cancellation_policy_id' => $request->cancellation_policy_id,
    //             'created_by' => auth()->id(),
    //         ]);

    //         // Store amenities
    //         if (!empty($amenities_ids)) {
    //             foreach ($amenities_ids as $amenity_id) {
    //                 PropertyAmenity::create([
    //                     'property_id' => $property->id,
    //                     'amenity_and_facility_id' => $amenity_id,
    //                 ]);
    //             }
    //         }

    //         // Upload photos
    //         if ($request->hasFile('photos')) {
    //             $i = 0;
    //             foreach ($request->file('photos') as $image) {
    //                 $path = $image->store('property', 'public');

    //                 PropertyPhoto::create([
    //                     'property_id' => $property->id,
    //                     'path' => $path,
    //                     'cover' => $i === 0 ? 1 : 0,
    //                 ]);

    //                 $i++;
    //             }
    //         }

    //         DB::commit();

    //         return response()->json([
    //             'status' => 'success',
    //             'message' => 'Property created successfully.',
    //             'data' => $property,
    //         ], 201);

    //     } catch (Exception $e) {
    //         DB::rollBack();

    //         return response()->json([
    //             'status' => 'error',
    //             'message' => $e->getMessage(),
    //         ], 500);
    //     }
    // }


    public function contactUs()
    {
        try {
            return response()->json([
                'status' => 'success',
                'page' => [
                    'title' => 'Get in Touch',
                    'description' => 'Have questions about your booking or need assistance? Our dedicated support team is here to help you 24/7.',
                ],
                'contact_info' => [
                    'call_us' => [
                        'title' => 'Call Us',
                        'availability' => 'Available Mon-Fri, 9am-6pm',
                        'phone' => '+1 (234) 567-890',
                    ],
                    'email_us' => [
                        'title' => 'Email Us',
                        'response_time' => "We'll respond within 24 hours",
                        'email' => 'support@hausly.com',
                    ],
                    'visit_us' => [
                        'title' => 'Visit Us',
                        'address' => [
                            'street' => '123 Business Street',
                            'city'   => 'New York',
                            'state'  => 'NY',
                            'zip'    => '10001',
                        ],
                    ],
                ],
                'why_contact_us' => [
                    [
                        'title' => 'Quick Response',
                        'description' => 'Get answers within 24 hours from our dedicated team.',
                    ],
                    [
                        'title' => 'Expert Support',
                        'description' => 'Our travel specialists have years of industry experience.',
                    ],
                    [
                        'title' => 'Secure & Private',
                        'description' => 'Your information is always protected and confidential.',
                    ],
                    [
                        'title' => 'Multilingual Support',
                        'description' => 'Assistance available in multiple languages worldwide.',
                    ],
                ],
                'business_hours' => [
                    'monday_friday' => '9:00 AM - 6:00 PM',
                    'saturday'      => '10:00 AM - 4:00 PM',
                    'sunday'        => 'Closed',
                    'emergency'     => '24/7 Emergency Support available for urgent booking issues.',
                ]
            ], 200);

        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => $e->getMessage()
            ], 500);
        }
    }


    public function faqs(Request $request)
    {
        try {
            $search = $request->query('search');

            // 1️⃣ FAQs array
            $faqs = [
                [
                    'question' => 'How do I make a reservation?',
                    'answer'   => 'Making a reservation is simple! Search for your desired destination and dates, select your preferred hotel, choose your room type, and complete the booking form. You will receive a confirmation email immediately after booking.',
                    'category' => 'Booking'
                ],
                [
                    'question' => 'What payment methods do you accept?',
                    'answer'   => 'We accept all major credit/debit cards, PayPal, and other secure online payment methods.',
                    'category' => 'Payment'
                ],
                [
                    'question' => 'Can I cancel or modify my reservation?',
                    'answer'   => 'Yes, you can cancel or modify your reservation depending on the hotel’s cancellation policy.',
                    'category' => 'Cancellation'
                ],
                [
                    'question' => 'What is your check-in and check-out time?',
                    'answer'   => 'Standard check-in time is 3:00 PM and check-out is 11:00 AM unless otherwise specified.',
                    'category' => 'Booking'
                ],
                [
                    'question' => 'Are pets allowed in the hotel?',
                    'answer'   => 'Pet policies vary by property. Please check the property details before booking.',
                    'category' => 'Amenities'
                ],
                [
                    'question' => 'Is breakfast included in the room rate?',
                    'answer'   => 'Breakfast inclusion depends on the room type and property. Please refer to the booking details.',
                    'category' => 'Amenities'
                ],
                [
                    'question' => 'Do you offer airport shuttle services?',
                    'answer'   => 'Some properties provide airport shuttle services. Check property amenities for availability.',
                    'category' => 'Amenities'
                ],
                [
                    'question' => 'How will I receive my booking confirmation?',
                    'answer'   => 'Booking confirmation is sent immediately via email once your reservation is complete.',
                    'category' => 'Booking'
                ],
                [
                    'question' => 'What if I need to change my reservation dates?',
                    'answer'   => 'You can modify your booking according to the property’s modification policy.',
                    'category' => 'Booking'
                ],
                [
                    'question' => 'Is my payment information secure?',
                    'answer'   => 'Yes, all transactions are encrypted and processed securely using industry-standard protocols.',
                    'category' => 'Payment'
                ],
                [
                    'question' => 'Can I get a refund if I cancel my booking?',
                    'answer'   => 'Refund eligibility depends on the property’s cancellation policy.',
                    'category' => 'Cancellation'
                ],
                [
                    'question' => 'Do you have free Wi-Fi?',
                    'answer'   => 'Most properties offer free Wi-Fi. Check property details before booking.',
                    'category' => 'Amenities'
                ],
            ];

            // 2️⃣ Apply search filter
            if ($search) {
                $faqs = array_filter($faqs, function($faq) use ($search) {
                    return stripos($faq['question'], $search) !== false
                        || stripos($faq['answer'], $search) !== false;
                });
                // Reindex array
                $faqs = array_values($faqs);
            }

            return response()->json([
                'status' => 'success',
                'title'  => 'Frequently Asked Questions',
                'subtitle' => 'Everything you need to know about booking your perfect stay',
                'categories' => ['All', 'Booking', 'Payment', 'Cancellation', 'Amenities'],
                'faqs' => $faqs,
                'support' => [
                    'email' => 'support@hausly.com',
                    'phone' => '+1 (234) 567-890',
                    'available' => '24/7'
                ]
            ], 200);

        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => $e->getMessage()
            ], 500);
        }
    }


    public function termsConditions()
    {
        try {
            $terms = [
                'last_updated' => 'November 11, 2025',
                'introduction' => 'Welcome to our hotel booking platform. By accessing and using our services, you agree to be bound by these Terms and Conditions. These terms govern your use of our website, mobile applications, and all related services. If you do not agree with any part of these terms, please do not use our services.',
                'booking_reservations' => [
                    'booking_process' => 'All bookings made through our platform are subject to availability and confirmation by the respective hotel. You will receive a booking confirmation via email once your reservation is successfully processed. Please verify all details in your confirmation email.',
                    'booking_requirements' => [
                        'You must be at least 18 years old to make a booking',
                        'You must provide accurate and complete information',
                        'You must have a valid payment method',
                        'You agree to pay all applicable charges and fees',
                    ],
                    'price_payment' => 'All prices displayed are in the local currency and include applicable taxes unless otherwise stated. Payment is processed securely at the time of booking. We accept major credit cards, debit cards, and other payment methods as indicated on our platform.',
                ],
                'cancellation_refund_policy' => [
                    'cancellation_terms' => 'Cancellation policies vary by hotel and booking type. The specific cancellation policy for your reservation will be clearly stated during the booking process and in your confirmation email. Please review these details carefully before completing your booking.',
                    'standard_cancellation_timeline' => [
                        'Free Cancellation: Cancel up to 48 hours before check-in for a full refund (where applicable)',
                        'Late Cancellation: Cancellations within 48 hours may incur charges',
                        'No-Show: Failure to check-in will result in full charges',
                    ],
                    'refund_processing' => 'Approved refunds will be processed within 7-14 business days to the original payment method. Processing times may vary depending on your financial institution.',
                ],
                'check_in_check_out' => [
                    'standard_times' => 'Standard check-in time is 3:00 PM and check-out time is 11:00 AM, unless otherwise specified by the hotel. Early check-in and late check-out may be available upon request and subject to additional charges.',
                    'required_at_check_in' => [
                        'Valid government-issued photo identification',
                        'Credit card for incidental charges and security deposit',
                        'Booking confirmation number',
                    ],
                ],
                'user_conduct_responsibilities' => [
                    'Provide accurate, current, and complete information',
                    'Maintain the security of your account credentials',
                    'Respect hotel property and other guests',
                    'Comply with all hotel rules and policies',
                    'Not use our services for any illegal or unauthorized purpose',
                    'Note: Violation of these terms may result in immediate cancellation of your booking without refund and permanent ban from our platform.',
                ],
                'privacy_data_protection' => [
                    'We are committed to protecting your privacy and personal information. Your data is collected, processed, and stored in accordance with our Privacy Policy and applicable data protection laws.',
                    'data_we_collect' => [
                        'Personal information (name, email, phone number)',
                        'Payment information (processed securely)',
                        'Booking preferences and travel history',
                        'Device and usage information',
                    ]
                ],
                'liability_disclaimers' => [
                    'service_disclaimer' => 'Our platform acts as an intermediary between guests and hotels. We facilitate bookings but are not responsible for the actual provision of accommodation services. Hotels are independent service providers responsible for their own services, amenities, and facilities.',
                    'limitation_of_liability' => 'We are not liable for any direct, indirect, incidental, special, or consequential damages arising from your use of our services or inability to access accommodation. This includes, but is not limited to, damages for loss of profits, data, or business opportunities.',
                    'force_majeure' => 'We are not responsible for any failure to perform our obligations due to circumstances beyond our reasonable control, including natural disasters, pandemics, war, terrorism, riots, or government actions.',
                ],
                'intellectual_property' => 'All content on our platform, including text, graphics, logos, images, videos, and software, is the property of our company or our licensors and is protected by copyright, trademark, and other intellectual property laws. You may not reproduce, distribute, modify, create derivative works, publicly display, or exploit any content from our platform without our express written permission.',
                'dispute_resolution' => 'In the event of any dispute arising from these terms or your use of our services, you agree to first attempt to resolve the dispute informally by contacting our customer support team. If the dispute cannot be resolved informally, you agree that any legal action shall be governed by the laws of the jurisdiction in which our company is registered, and you consent to the exclusive jurisdiction of the courts in that jurisdiction.',
                'modifications' => 'We reserve the right to modify these Terms and Conditions at any time. Changes will be effective immediately upon posting to our platform. Your continued use of our services after any changes constitutes acceptance of the new terms. We encourage you to review these terms periodically to stay informed of any updates.',
                'questions_concerns' => [
                    'email' => 'support@hotelbook.com',
                    'phone' => '+1 (800) 123-4567',
                    'support_hours' => '24/7 Available',
                ],
                'acknowledgment' => 'By using our hotel booking services, you acknowledge that you have read, understood, and agree to be bound by these Terms and Conditions. Thank you for choosing our platform for your accommodation needs.'
            ];

            return response()->json([
                'status' => 'success',
                'title' => 'Terms & Conditions',
                'data'  => $terms
            ], 200);

        } catch (\Exception $e) {
            return response()->json([
                'status'  => 'error',
                'message' => $e->getMessage()
            ], 500);
        }
    }


    public function privacyPolicy()
    {
        try {
            $privacy = [
                'last_updated' => 'November 11, 2025',
                'introduction' => 'Welcome to our Privacy Policy. This document explains how we collect, use, disclose, and safeguard your personal information when you use our hotel booking platform. We are committed to protecting your privacy and ensuring the security of your personal data in compliance with applicable data protection laws. By using our services, you consent to the data practices described in this policy. Please read this policy carefully to understand our practices regarding your personal information.',
                'information_we_collect' => [
                    'personal_information' => [
                        'Account Information: Name, email address, phone number, password',
                        'Booking Details: Travel dates, guest information, special requests',
                        'Payment Information: Credit/debit card details, billing address',
                        'Identity Verification: Government-issued ID, passport information',
                        'Communication Data: Messages, reviews, feedback, customer support inquiries',
                    ],
                    'automatically_collected_information' => [
                        'Device Information: IP address, browser type, operating system, device identifiers',
                        'Usage Data: Pages visited, search queries, booking history, preferences',
                        'Location Data: GPS coordinates, Wi-Fi access points (with your permission)',
                        'Cookies & Tracking: Session data, analytics, advertising identifiers',
                    ],
                    'information_from_third_parties' => 'We may receive information about you from third parties such as partner hotels, payment processors, social media platforms (if you connect your account), and marketing partners to enhance your experience and provide better services.'
                ],
                'how_we_use_your_information' => [
                    'Service Delivery' => 'Process and manage your bookings, communicate with hotels, send confirmations, and provide customer support.',
                    'Payment Processing' => 'Process payments, prevent fraud, detect security incidents, and maintain financial records.',
                    'Personalization' => 'Customize your experience, provide personalized recommendations, and remember your preferences.',
                    'Marketing & Communications' => 'Send promotional offers, newsletters, travel tips, and updates about our services (you can opt-out anytime).',
                    'Analytics & Improvement' => 'Analyze usage patterns, improve our platform, develop new features, and enhance user experience.',
                    'Legal Compliance' => 'Comply with legal obligations, enforce our terms, resolve disputes, and protect our rights and users.'
                ],
                'information_sharing_disclosure' => [
                    'Hotels & Accommodation Providers' => 'We share necessary booking details with hotels to fulfill your reservation. This includes your name, contact information, payment details, and special requests.',
                    'Service Providers' => 'We work with trusted third-party service providers who assist us with payment processing, data analytics, customer service, marketing, and IT services. These providers are bound by confidentiality agreements.',
                    'Business Transfers' => 'In the event of a merger, acquisition, reorganization, or sale of assets, your information may be transferred to the acquiring entity.',
                    'Legal Requirements' => 'We may disclose your information when required by law, court order, or government regulation, or to protect our rights, property, safety, or that of our users.'
                ],
                'data_security' => [
                    'description' => 'We implement industry-standard security measures to protect your personal information from unauthorized access, alteration, disclosure, or destruction.',
                    'security_measures' => [
                        'SSL/TLS encryption for data transmission',
                        'Secure payment processing with PCI DSS compliance',
                        'Regular security audits and vulnerability assessments',
                        'Access controls and authentication protocols',
                        'Data encryption at rest and in transit',
                        'Employee training on data protection practices'
                    ],
                    'note' => 'While we strive to protect your data, no method of transmission over the internet or electronic storage is 100% secure. Please use strong passwords and keep your account credentials confidential.'
                ],
                'your_rights_choices' => [
                    'Access' => 'Request a copy of your personal data we hold',
                    'Correction' => 'Update or correct inaccurate information',
                    'Deletion' => 'Request deletion of your personal data',
                    'Portability' => 'Receive your data in a portable format',
                    'Object' => 'Object to certain data processing activities',
                    'Opt-Out' => 'Unsubscribe from marketing communications',
                    'note' => 'To exercise any of these rights, please contact us using the information provided at the bottom of this page. We will respond to your request within 30 days.'
                ],
                'cookies_tracking' => [
                    'description' => 'We use cookies and similar tracking technologies to enhance your experience, analyze usage, and deliver personalized content.',
                    'types_of_cookies' => [
                        'Essential Cookies: Required for basic site functionality',
                        'Performance Cookies: Help us understand how visitors use our site',
                        'Functional Cookies: Remember your preferences and choices',
                        'Advertising Cookies: Deliver relevant ads based on your interests'
                    ],
                    'note' => 'You can control cookie preferences through your browser settings. Disabling certain cookies may affect website functionality.'
                ],
                'data_retention' => [
                    'description' => 'We retain your personal information only for as long as necessary to fulfill the purposes outlined in this policy, comply with legal obligations, resolve disputes, and enforce our agreements.',
                    'retention_periods' => [
                        'Account Data: Retained while your account is active and up to 7 years after closure',
                        'Booking Records: Retained for 7-10 years for legal and tax purposes',
                        'Marketing Data: Retained until you opt-out or for up to 3 years',
                        'Support Communications: Retained for up to 5 years'
                    ]
                ],
                'childrens_privacy' => 'Our services are not intended for individuals under the age of 18. We do not knowingly collect personal information from children. If you are a parent or guardian and believe your child has provided us with personal information, please contact us immediately. Upon verification, we will promptly delete such information from our records.',
                'international_data_transfers' => 'Your information may be transferred to and processed in countries other than your country of residence. We ensure appropriate safeguards such as standard contractual clauses approved by regulatory authorities.',
                'changes_to_policy' => 'We may update this Privacy Policy from time to time. Significant changes will be notified via email, website notice, or in-app notification. Continued use constitutes acceptance of the updated policy.',
                'contact' => [
                    'email' => 'privacy@hotelbook.com',
                    'phone' => '+1 (800) 123-4567',
                    'address' => '123 Privacy Lane, Suite 456',
                    'data_protection_officer' => 'dpo@hotelbook.com'
                ],
                'certifications' => ['SSL Secure', 'GDPR Compliant', 'PCI DSS', 'ISO Certified'],
                'acknowledgment' => 'By using our hotel booking services, you acknowledge that you have read and understood this Privacy Policy and agree to our data practices as described. Thank you for trusting us with your personal information.'
            ];

            return response()->json([
                'status' => 'success',
                'title'  => 'Privacy Policy',
                'data'   => $privacy
            ], 200);

        } catch (\Exception $e) {
            return response()->json([
                'status'  => 'error',
                'message' => $e->getMessage()
            ], 500);
        }
    }


    protected $allowedCurrencies = ['USD', 'GBP', 'QAR', 'INR', 'BDT'];


    public function convertAndUpdate(Request $request)
    {
        // Current currency (source) and target currency
        $from = strtoupper(trim($request->get('from')));
        $to   = strtoupper(trim($request->get('convert', 'USD')));

        // Validate source and target currencies
        if (!in_array($from, $this->allowedCurrencies)) {
            return response()->json([
                'error' => "Invalid source currency: {$from}"
            ], 400);
        }

        if (!in_array($to, $this->allowedCurrencies)) {
            return response()->json([
                'error' => "Invalid target currency: {$to}"
            ], 400);
        }

        // Skip if source and target are the same
        if ($from === $to) {
            return response()->json([
                'message' => 'Source and target currency are the same. Nothing to update.',
                'updated_rows' => 0
            ]);
        }

        // Get target currency ID
        $toCurrencyId = Currency::where('short_name', $to)->value('id');
        if (!$toCurrencyId) {
            return response()->json([
                'error' => 'Target currency not found in database'
            ], 400);
        }

        // Get source currency ID
        $fromCurrencyId = Currency::where('short_name', $from)->value('id');
        // dd($fromCurrencyId);
        if (!$fromCurrencyId) {
            return response()->json([
                'error' => 'Source currency not found in database'
            ], 400);
        }

        // Load properties with current currency
        $properties = Property::with('currency')
            ->where('currency_id',4)
            ->get();

            // dd($fromCurrencyId,$properties);

        $updatedRows = 0;

        foreach ($properties as $property) {

            // Skip if currency missing
            if (!$property->currency || empty($property->currency->short_name)) {
                continue;
            }

            // Get exchange rate safely (cached for 30 minutes)
            $rate = Cache::remember(
                "fx:{$from}:{$to}",
                now()->addHour(),
                function () use ($from, $to) {
                    try {
                        // Proper EUR handling
                        if ($from === 'EUR') {
                            // From EUR to target
                            return (float) $this->exchangeRate->exchangeRate('EUR', $to);
                        } elseif ($to === 'EUR') {
                            // From source to EUR
                            return 1 / (float) $this->exchangeRate->exchangeRate('EUR', $from);
                        } else {
                            // Cross rate via EUR
                            $rateFromEur = (float) $this->exchangeRate->exchangeRate('EUR', $from);
                            $rateToEur   = (float) $this->exchangeRate->exchangeRate('EUR', $to);

                            if ($rateFromEur > 0) {
                                return $rateToEur / $rateFromEur;
                            }

                            return 0;
                        }
                    } catch (\Exception $e) {
                        return 0;
                    }
                }
            );
            // dd($rate);

            // Skip invalid rate
            if ($rate <= 0) {
                continue;
            }

            // Convert & update prices
            $property->base_price_per_night = round($property->base_price_per_night * $rate, 2);
            $property->offer_price          = round($property->offer_price * $rate, 2);
            $property->currency_id          = $toCurrencyId;

            // $property->save();
            // $updatedRows++;
        }

        return response()->json([
            'message' => "Currency converted from {$from} to {$to}",
            // 'updated_rows' => $updatedRows,
            'converted_currency_id' => $toCurrencyId
        ]);
    }


    public function propertyOffersFilter(Request $request, $id)
    {
        try {
            $offerDetails = Offer::find($id);

            if (!$offerDetails) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Offer not found',
                ], 404);
            }

            $offers = Property::with([
                    'country',
                    'photos',
                    'amenities',
                    'reviews.user',
                    'room_types',
                    'transports',
                    'locations.city',
                    'locations.country',
                ])
                ->where('offer_id', $id)
                ->whereNotNull('offer_price')
                ->where('offer_price', '>', 0)
                ->orderBy('offer_price', 'asc')
                ->paginate(10);

            return response()->json([
                'status'    => 'success',
                'title'     => $offerDetails->title,
                'subtitle'  => $offerDetails->subtitle,
                'content'   => $offerDetails->content,
                'photo_path'=> $offerDetails->photo_path,
                'data'      => $offers
            ], 200);

        } catch (\Throwable $e) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Failed to fetch offers',
                'error'   => config('app.debug') ? $e->getMessage() : null
            ], 500);
        }
    }







}
