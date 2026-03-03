<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Property;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class HostDashboardController extends Controller
{
private function hostUser()
    {
        $user = Auth::user();

        if (!$user) {
            return response()->json([
                'success' => false,
                'message' => 'You are not authenticated!'
            ], 403);
        }

        if ($user->user_type !== 2) {
            return response()->json([
                'success' => false,
                'message' => 'You are not a Host!!'
            ], 403);
        }

        return $user;
    }

    public function index(){


    }
    public function overview(){

        $user = $this->hostUser();

        if ($user instanceof \Illuminate\Http\JsonResponse) {
            return $user;
        }
            $transactions = [
            [
                "id" => 1,
                "date" => "2026-01-05",
                "type" => "earning",
                "property" => "Hotel Sea View",
                "booking_id" => "BK-1001",
                "amount" => 4500,
                "status" => "completed"
            ],
            [
                "id" => 2,
                "date" => "2026-01-06",
                "type" => "earning",
                "property" => "Ocean Pearl Resort",
                "booking_id" => "BK-1002",
                "amount" => 7200,
                "status" => "completed"
            ],
            [
                "id" => 3,
                "date" => "2026-01-07",
                "type" => "refund",
                "property" => "Hilltop Cottage",
                "booking_id" => "BK-1003",
                "amount" => -1800,
                "status" => "refunded"
            ],
            [
                "id" => 4,
                "date" => "2026-01-08",
                "type" => "earning",
                "property" => "City Lights Apartment",
                "booking_id" => "BK-1004",
                "amount" => 5600,
                "status" => "pending"
            ],
            [
                "id" => 5,
                "date" => "2026-01-09",
                "type" => "earning",
                "property" => "Lakeview Resort",
                "booking_id" => "BK-1005",
                "amount" => 9100,
                "status" => "completed"
            ],
            [
                "id" => 6,
                "date" => "2026-01-10",
                "type" => "earning",
                "property" => "Green Valley Lodge",
                "booking_id" => "BK-1006",
                "amount" => 3900,
                "status" => "completed"
            ],
            [
                "id" => 7,
                "date" => "2026-01-11",
                "type" => "refund",
                "property" => "Sunset Villa",
                "booking_id" => "BK-1007",
                "amount" => -2500,
                "status" => "refunded"
            ],
            [
                "id" => 8,
                "date" => "2026-01-12",
                "type" => "earning",
                "property" => "Royal Palace Hotel",
                "booking_id" => "BK-1008",
                "amount" => 12000,
                "status" => "completed"
            ],
            [
                "id" => 9,
                "date" => "2026-01-13",
                "type" => "earning",
                "property" => "Beachfront Bungalow",
                "booking_id" => "BK-1009",
                "amount" => 6700,
                "status" => "pending"
            ],
            [
                "id" => 10,
                "date" => "2026-01-14",
                "type" => "earning",
                "property" => "Mountain Escape Resort",
                "booking_id" => "BK-1010",
                "amount" => 8400,
                "status" => "completed"
            ]
        ];

        // $transactions=[];



        return response()->json([
            'success' => true,
            'data' => [
                'available_balance' => 11,
                'pending_earnings'  => 12,
                'total_earnings'    => 10,
                'next_payout' => [
                    'amount' => 100,
                    'date'   => now()->addDays(7)->format('Y-m-d'),
                ],
                'recent_transaction'=>$transactions
            ]
        ]);


    }
    public function payout_history(Request $request){


        $user = $this->hostUser();

        if ($user instanceof \Illuminate\Http\JsonResponse) {
            return $user;
        }


        $payouts = [
                [
                    "id" => 1,
                    "created_at" => "2026-01-05 10:15:00",
                    "payout_date" => "2026-01-07 11:20:00",
                    "amount" => 1200,
                    "payout_method" => "Bank Transfer",
                    "payout_by" => "GC0122344645",
                    "status" => "Completed",
                    "reference_id" => "PAYOUT-2026-001",
                    // "actions" => ["view", "download"]
                ],
                [
                    "id" => 2,
                    "created_at" => "2026-01-06 11:20:00",
                    "payout_date" => "2026-01-08 11:20:00",
                    "amount" => 950,
                    "payout_method" => "PayPal",
                    "payout_by" => "GC0122344645",
                    "status" => "Pending",
                    "reference_id" => "PAYOUT-2026-002",
                    // "actions" => ["view"]
                ],
                [
                    "id" => 3,
                    "created_at" => "2026-01-07 09:45:00",
                    "payout_date" => "2026-01-09 11:20:00",
                    "amount" => 1500,
                    "payout_method" => "Bank Transfer",
                     "payout_by" => "GC0122344645",
                    "status" => "Completed",
                    "reference_id" => "PAYOUT-2026-003",
                    // "actions" => ["view", "download"]
                ],
                [
                    "id" => 4,
                    "created_at" => "2026-01-08 14:30:00",
                    "payout_date" => "2026-01-10 11:20:00",
                    "amount" => 780,
                    "payout_method" => "PayPal",
                     "payout_by" => "GC0122344645",
                    "status" => "Processing",
                    "reference_id" => "PAYOUT-2026-004",
                    // "actions" => ["view"]
                ],
                [
                    "id" => 5,
                    "created_at" => "2026-01-09 12:00:00",
                    "payout_date" => "2026-01-11 11:20:00",
                    "amount" => 1340,
                    "payout_method" => "Bank Transfer",
                     "payout_by" => "GC0122344645",
                    "status" => "Completed",
                    "reference_id" => "PAYOUT-2026-005",
                    // "actions" => ["view", "download"]
                ],
                [
                    "id" => 6,
                    "created_at" => "2026-01-10 16:45:00",
                    "payout_date" => "2026-01-12 11:20:00",
                    "amount" => 2000,
                    "payout_method" => "Bank Transfer",
                     "payout_by" => "GC0122344645",
                    "status" => "Pending",
                    "reference_id" => "PAYOUT-2026-006",
                    // "actions" => ["view"]
                ],
                [
                    "id" => 7,
                    "created_at" => "2026-01-11 08:30:00",
                    "payout_date" => "2026-01-13 11:20:00",
                    "amount" => 500,
                    "payout_method" => "PayPal",
                     "payout_by" => "GC0122344645",
                    "status" => "Completed",
                    "reference_id" => "PAYOUT-2026-007",
                    // "actions" => ["view", "download"]
                ],
                [
                    "id" => 8,
                    "created_at" => "2026-01-12 13:15:00",
                    "payout_date" => "2026-01-14 11:20:00",
                    "amount" => 860,
                    "payout_method" => "Bank Transfer",
                     "payout_by" => "GC0122344645",
                    "status" => "Processing",
                    "reference_id" => "PAYOUT-2026-008",
                    // "actions" => ["view"]
                ],
                [
                    "id" => 9,
                    "created_at" => "2026-01-13 09:50:00",
                    "payout_date" => "2026-01-15 11:20:00",
                     "payout_by" => "GC0122344645",
                    "amount" => 1230,
                    "payout_method" => "PayPal",
                    "status" => "Completed",
                    "reference_id" => "PAYOUT-2026-009",
                    // "actions" => ["view", "download"]
                ],
                [
                    "id" => 10,
                    "created_at" => "2026-01-14 11:40:00",
                    "payout_date" => "2026-01-16 11:20:00",
                    "amount" => 1450,
                    "payout_method" => "Bank Transfer",
                     "payout_by" => "GC0122344645",
                    "status" => "Pending",
                    "reference_id" => "PAYOUT-2026-010",
                    // "actions" => ["view"]
                ]
            ];



    // Get filters from request
    $fromDate = $request->input('from_date'); // expected format: 'Y-m-d'
    $toDate = $request->input('to_date');     // expected format: 'Y-m-d'
    $status = $request->input('status');      // e.g., 'Completed', 'Pending', 'Processing'

    // Filter payouts
    $filtered = array_filter($payouts, function($payout) use ($fromDate, $toDate, $status) {
        $match = true;

        if ($fromDate) {
            $match = $match && ($payout['payout_date'] >= $fromDate);
        }
        if ($toDate) {
            $match = $match && ($payout['payout_date'] <= $toDate);
        }
        if ($status) {
            $match = $match && (strtolower($payout['status']) == strtolower($status));
        }

        return $match;
    });

    // Optional: Re-index array
    $filtered = array_values($filtered);

    // Pagination
    $page = (int) $request->input('page', 1);
    $perPage = (int) $request->input('per_page', 10);
    $total = count($filtered);
    $lastPage = ceil($total / $perPage);

    $offset = ($page - 1) * $perPage;
    $paginatedData = array_slice($filtered, $offset, $perPage);

    // Build pagination links
    $path = $request->url();
    $links = [
        'first' => $path . '?page=1&per_page=' . $perPage,
        'last' => $path . '?page=' . $lastPage . '&per_page=' . $perPage,
        'prev' => $page > 1 ? $path . '?page=' . ($page - 1) . '&per_page=' . $perPage : null,
        'next' => $page < $lastPage ? $path . '?page=' . ($page + 1) . '&per_page=' . $perPage : null,
    ];

    // $payouts=[];

    return response()->json([
        'total_paid_out' => 30,
        'total_payout' => 40,
        'average_payout' => 30,
        'payout_history' => $paginatedData,
        'links' => $links,
        'meta' => [
            'current_page' => $page,
            'from' => $total > 0 ? $offset + 1 : 0,
            'last_page' => $lastPage,
            'path' => $path,
            'per_page' => $perPage,
            'to' => min($offset + $perPage, $total),
            'total' => $total
        ]
    ]);
    }

    public function payout_method(){

        $user = $this->hostUser();

        if ($user instanceof \Illuminate\Http\JsonResponse) {
            return $user;
        }

        $bankDetails=[
                            ['account_name' => 'John', 'Account_NUMBER' => '54446626589'],
                            ['account_name' => 'John', 'Account_NUMBER' => '85565652652'],

                         ];
        $paymentSchedule='weekly';

        return response()->json([
            'success' => true,
            'data' => [
                'bankDetails' =>$bankDetails,
                'paymentSchedule'=>$paymentSchedule

            ]
        ]);


    }
    public function dashboard()
    {
        $user = $this->hostUser();

        if ($user instanceof \Illuminate\Http\JsonResponse) {
            return $user;
        }

        $todayCheckIns = 20;
        $todayCheckOuts = 10;
        $occupancyRate = 20;
        $nextNDaysOccupancy = 33;
        $occupancyVsLastPeriod = 11;

        $thisMonthEarnings = 19;
        $earningsVsLastPeriod = 11;

        $pendingPayout = 0;
        $nextPayoutDate = now()->addDays(7)->format('Y-m-d');

        $totalEarnings = 0;
        $availableForPayout = 0;
        $pendingEarnings = 0;

        $upcomingPayouts = [
            ['date' => now()->addDays(7)->format('Y-m-d'), 'amount' => 0],
            ['date' => now()->addDays(15)->format('Y-m-d'), 'amount' => 0]
        ];

        $thingsToDo = [
            ['title' => 'New Bookings', 'description' => '3 new bookings need confirmation'],
            ['title' => 'Pending Reservations', 'description' => 'Review and confirm pending reservations'],
            ['title' => 'Guest Messages', 'description' => '1 guest message awaiting response. Respond within 1 hour to maintain rating'],
            ['title' => 'Incomplete Properties', 'description' => '2 properties incomplete. Add photos and complete property details'],
            ['title' => 'Identity Verification', 'description' => 'Verify your identity. Required to enable instant payouts']
        ];

        $bookingImprovement = [
            ['title' => 'Enable Instant Booking', 'description' => 'Enable instant booking to increase conversion by 40%'],
            ['title' => 'Offer Weekday Discounts', 'description' => 'Offer weekday discounts to fill gaps in your calendar'],
            ['title' => 'Respond Quickly', 'description' => 'Respond to messages within 1 hour to maintain Superhost status']
        ];

        $upcomingBookings = [];

        return response()->json([
            'success' => true,
            'data' => [
                'todays_activity' => [
                    'check_ins' => $todayCheckIns,
                    'check_outs' => $todayCheckOuts,
                ],
                'occupancy_rate' => [
                    'current' => $occupancyRate,
                    'next_days' => $nextNDaysOccupancy,
                    'vs_last_period' => $occupancyVsLastPeriod
                ],
                'this_month_earnings' => [
                    'amount' => $thisMonthEarnings,
                    'vs_last_period' => $earningsVsLastPeriod
                ],
                'pending_payout' => [
                    'amount' => $pendingPayout,
                    'next_payout' => $nextPayoutDate
                ],
                'earning_and_payout'=> [
                    'earnings_balance' => [
                        'total_earnings' => $totalEarnings,
                        'this_month' => $thisMonthEarnings,
                        'available_for_payout' => $availableForPayout,
                        'pending_earnings' => $pendingEarnings,
                    ],
                    'upcoming_payouts' => $upcomingPayouts
                ],
                'things_to_do' => $thingsToDo,
                'booking_improvement' => $bookingImprovement,
                'upcoming_bookings' => $upcomingBookings
            ]
        ]);
    }

    public function calender(Request $request)
    {
        $user = $this->hostUser();

        if ($user instanceof \Illuminate\Http\JsonResponse) {
            return $user;
        }

        $userId = auth()->id();

        $properties = Property::with(['bookings:id,property_id,check_in,check_out'])->select('id')
            ->where('created_by', $userId)
            ->when($request->property_id, function ($query, $propertyId) {
                $query->where('id', $propertyId);
            })
            ->get();

        return response()->json($properties);
    }




}
