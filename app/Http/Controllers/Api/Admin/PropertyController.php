<?php

namespace App\Http\Controllers\api\admin;

use App\Http\Controllers\Controller;
use App\Mail\PropertyApprovedMail;
use App\Mail\PropertyDisapprovedMail;
use App\Models\Host;
use App\Models\Property;
use App\Models\PropertyAmenity;
use App\Models\PropertyBooking;
use App\Models\PropertyPhoto;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;


class PropertyController extends Controller
{
    public function allHost(Request $request)
    {
        try {
            $search       = $request->search;
            $hosts=Host::with('user:id,name,email,full_name,first_name,last_name')->select('id','user_id')->where('verify_status',1)
                ->when(isset($search), function ($q) use ($search) {
                    $q->whereHas('user', function ($q2) use ($search) {
                        $q2->where('name', 'LIKE', '%' . $search . '%')
                            ->orWhere('email', 'LIKE', '%' . $search . '%')
                            ->orWhere('first_name', 'LIKE', '%' . $search . '%')
                            ->orWhere('full_name', 'LIKE', '%' . $search . '%')
                            ->orWhere('last_name', 'LIKE', '%' . $search . '%');
                    });
                })->get();

            return response()->json([
                'success' => true,
                'data'    => $hosts,
            ], 200);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 500);
        }
    }

    public function index(Request $request)
    {
        try {
            $status       = $request->status;
            $location_id  = $request->location_id;
            $propertyName = $request->property_name;
            $perPage      = $request->per_page ?? 10;

            $properties = Property::withoutGlobalScope('active')->with([
                    'country',
                    'photos',
                    'amenities',
                    'reviews.user',
                    'room_types',
                    'transports',
                    'locations.city',
                    'locations.country',
                ])
                ->when(isset($status), function ($q) use ($status) {
                    $q->where('status', $status);
                })
                ->when(isset($location_id), function ($q) use ($location_id) {
                    $q->where('location_id', $location_id);
                })
                ->when(isset($propertyName), function ($q) use ($propertyName) {
                    $q->where('property_name', 'LIKE', '%' . $propertyName . '%');
                })
                ->orderBy('id', 'desc')
                ->paginate($perPage);

            return response()->json([
                'success' => true,
                'data'    => $properties,
            ], 200);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 500);
        }
    }
    public function show($id)
    {
        try {

            $property = Property::withoutGlobalScope('active')->with([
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
                ->withSum('reviews', 'rating')
                ->find($id);

            if (!$property) {
                return response()->json([
                    'status'  => 'error',
                    'message' => 'Property not found.'
                ], 404);
            }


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
    public function statusChange($id)
    {
        $property = Property::withoutGlobalScope('active')->findOrFail($id);
        if (!$property) {
            return response()->json([
                'success' => false,
                'message' => 'Property not found!'
            ], 404);
        }


        $today = now()->toDateString();
        
        $hasActiveOrFutureBooking = $property->bookings()
            ->whereDate('check_out', '>=', $today)
            ->exists();
        
        if ($hasActiveOrFutureBooking) {
            return response()->json([
                'status'  => 'error',
                'message' => 'This property has an active or upcoming booking. Status cannot be changed.'
            ], 422);
        }
    
        $property->status = $property->status == 1 ? 0 : 1;
        $property->save();
    
        return response()->json([
            'success' => true,
            'message' => 'Property status changed successfully!',
            'status'  => $property->status
        ], 200);
    }

    public function destroy($id){
        $property = Property::withoutGlobalScope('active')->find($id);
        $today = now()->toDateString();

        $alreadyBooked = PropertyBooking::where('property_id', $id)
                        ->where('check_out', '>', now())
                        ->exists();

        if($alreadyBooked){
            return response()->json([
                'success' => false,
                'message' => 'The property is already booked!! Can not be deleted!'
            ], 401);
        }

        if (!$property) {
            return response()->json([
                'success' => false,
                'message' => 'Property not found!'
            ], 404);
        }
        $user = Auth::user();

        if (!$user) {
            return response()->json([
                'success' => false,
                'message' => 'You are not authenticated!'
            ], 401);
        }

        if ($user->user_type !== 3) {
            return response()->json([
                'success' => false,
                'message' => 'You are not authorized!'
            ], 403);
        }

        $property->delete();
        return response()->json([
                    'success' => true,
                    'message' => 'Property deleted successfully!',
                ], 200);


    }
    public function propertyApproval($id)
    {
        $property = Property::withoutGlobalScope('active')->find($id);
    
        if (!$property) {
            return response()->json([
                'success' => false,
                'status'  => 'not_found',
                'message' => 'Property not found or has been removed.'
            ], 404);
        }
    
        $today = now()->toDateString();
    
        $hasActiveOrFutureBooking = $property->bookings()
            ->whereDate('check_out', '>=', $today)
            ->exists();
    
        if ($hasActiveOrFutureBooking && $property->is_approved == 1) {
            return response()->json([
                'success' => false,
                'status'  => 'blocked',
                'message' => 'This property has an active or upcoming booking. Approval cannot be removed.'
            ], 422);
        }
    
        $user = $property->user;
    
        DB::beginTransaction();
    
        try {
            if ($property->is_approved == 0) {
                $property->is_approved = 1;
                $mail = new PropertyApprovedMail($user);
            } else {
                $property->is_approved = 0;
                $mail = new PropertyDisapprovedMail($user);
            }
    
            $property->save();
    
            DB::commit();
    
            // Mail::to($user->email)->cc(['shantanamirdha2016@gmail.com', 'manager@example.com'])->send($mail);
            Mail::to($user->email)->cc('milanaciltd@gmail.com')->send($mail);
    
            return response()->json([
                'success' => true,
                'status'  => 'ok',
                'message' => 'Property approval status updated successfully.',
                'data'    => [
                    'is_approved' => $property->is_approved
                ]
            ], 200);
    
        } catch (\Throwable $e) {
            DB::rollBack();
    
            return response()->json([
                'success' => false,
                'status'  => 'failed',
                'message' => 'Failed to update property approval.',
                'error'   =>  $e->getMessage()
            ], 500);
        }
    }
    public function propertyUpdate(Request $request,$id)
    {
        $user = auth()->user();
    
        DB::beginTransaction();

        try {
            $user = Auth::user();

            if (!$user) {
                return response()->json([
                    'success' => false,
                    'message' => 'You are not authenticated!'
                ], 401);
            }

            if ($user->user_type !== 3) {
                return response()->json([
                    'success' => false,
                    'message' => 'You are not authorized!'
                ], 403);
            }
            // $id = $request->input('id', null);

            $property = Property::withoutGlobalScope('active')
                ->with(['amenities', 'photos'])
                ->where('id', $id)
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
                [$latitude, $longitude] = array_map('trim', explode(',', $request->map_location));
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
                PropertyPhoto::whereIn('id', $deletedPhotos)->delete();
            }

            // -----------------------------
            // Insert newly uploaded photos
            // -----------------------------
            if ($request->hasFile('photos')) {
                foreach ($request->file('photos') as $image) {
                    $path = $image->store('property_draft', 'public');

                    PropertyPhoto::create([
                        'property_id' => $property->id,
                        'path'        => $path,
                        'cover'       => 0,
                    ]);
                }
            }

            // -----------------------------
            // Fix cover photo if none exists
            // -----------------------------
            $coverExists = PropertyPhoto::where('property_id', $property->id)
                ->where('cover', 1)
                ->exists();

            if (!$coverExists) {
                $firstPhoto = PropertyPhoto::where('property_id', $property->id)->first();
                if ($firstPhoto) {
                    $firstPhoto->update(['cover' => 1]);
                }
            }

            DB::commit();

            return response()->json([
                'status'  => 'success',
                'message' => 'Property updated successfully.',
                'data'    => $property->fresh(['amenities', 'photos'])
            ], 200);

        } catch (\Exception $e) {
            DB::rollback();
            return response()->json([
                'status'  => 'error',
                'message' => $e->getMessage()
            ], 500);
        }
    }



}
