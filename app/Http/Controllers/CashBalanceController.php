<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Carbon;
use Illuminate\Http\Request;
use App\Models\CashBalance;
use App\Models\Purchase;
use App\Models\Expense;
use App\Models\Sales;
use Exception;
use App\Models\MrrTransaction;
use App\Models\SupplierTransaction;
use App\Models\CustomerTransaction;
use App\Models\SaleReturn;
use App\Models\PurchaseReturn;
use App\Models\User;
use Laravel\Sanctum\PersonalAccessToken;
use App\Models\AdditionalCash;


class CashBalanceController extends Controller
{

    public function store(Request $request)
    {
        DB::beginTransaction();
        try {

            $branch_id = auth()->user()->branch_id;

            // Get all users from the same branch
            $users = User::where('id', '!=', auth()->user()->id)->where('branch_id', $branch_id)->pluck('id');

            // Delete all tokens for those users
            PersonalAccessToken::whereIn('tokenable_id', $users)
                ->where('tokenable_type', User::class)
                ->delete();




            // Purchase::where('branch_id', $branch_id)
            //     ->where(function ($query) {
            //         $query->where('verify_status', 0)
            //             ->orWhereNull('verify_status');
            //     })->update(['verify_status' => 2]);

            // PurchaseReturn::where('branch_id', $branch_id)
            //     ->where(function ($query) {
            //         $query->where('verify_status', 0)
            //             ->orWhereNull('verify_status');
            //     })->update(['verify_status' => 2]);

            // Sales::where('branch_id', $branch_id)
            //     ->where(function ($query) {
            //         $query->where('verify_status', 0)
            //             ->orWhereNull('verify_status');
            //     })->update(['verify_status' => 2]);

            // SaleReturn::where('branch_id', $branch_id)
            //     ->where(function ($query) {
            //         $query->where('verify_status', 0)
            //             ->orWhereNull('verify_status');
            //     })->update(['verify_status' => 2]);





            $cash_balance = CashBalance::create([
                'count_1000' => $request->input('count_1000') ?? null,
                'count_500' => $request->input('count_500') ?? null,
                'count_200' => $request->input('count_200') ?? null,
                'count_100' => $request->input('count_100') ?? null,
                'count_50' => $request->input('count_50') ?? null,
                'count_20' => $request->input('count_20') ?? null,
                'count_10' => $request->input('count_10') ?? null,
                'count_5' => $request->input('count_5') ?? null,
                'count_2' => $request->input('count_2') ?? null,
                'count_1' => $request->input('count_1') ?? null,
                'cash_opening_amount' => $request->input('cash_opening_amount') ?? null,
                'cash_sales' => $request->input('cash_sales') ?? null,
                'cash_sales_return' => $request->input('cash_sales_return') ?? null,
                'getis_received' => $request->input('getis_received') ?? null,
                'getis_paid' => $request->input('getis_paid') ?? null,
                'cash_purchased' => $request->input('cash_purchased') ?? null,
                'cash_total_additions' => $request->input('cash_total_additions') ?? null,
                'cash_total_subtraction_and_expense' => $request->input('cash_total_subtraction_and_expense') ?? null,
                'have_register_balance' => $request->input('have_register_balance') ?? null,
                'cash_closing_amount' => $request->input('cash_closing_amount') ?? null,
                'note' => $request->input('note') ?? null,
                'type' => $request->input('type') ?? null,
                'cash_purchase_return' => $request->input('cash_purchase_return') ?? null,
                'sales_cash_amount' => $request->input('sales_cash_amount') ?? null,
                'sales_amount_due' => $request->input('sales_amount_due') ?? null,
                'sales_total_amount' => $request->input('sales_total_amount') ?? null,
                'total_customer_due_received' => $request->input('total_customer_due_received') ?? null,
                'purchase_cash_amount' => $request->input('purchase_cash_amount') ?? null,
                'purchase_amount_due' => $request->input('purchase_amount_due') ?? null,
                'purchase_total_amount' => $request->input('purchase_total_amount') ?? null,
                'total_purchase_due_paid' => $request->input('total_purchase_due_paid') ?? null,







                'purchase_return_cash_amount' => $request->input('purchase_return_cash_amount') ?? null,
                'purchase_return_amount_due' => $request->input('purchase_return_amount_due') ?? null,
                'purchase_return_total_amount' => $request->input('purchase_return_total_amount') ?? null,
                'total_purchase_return_due_receive' => $request->input('total_purchase_return_due_receive') ?? null,

                'sales_return_cash_amount' => $request->input('sales_return_cash_amount') ?? null,
                'sales_return_amount_due' => $request->input('sales_return_amount_due') ?? null,
                'sales_return_total_amount' => $request->input('sales_return_total_amount') ?? null,
                'total_customer_due_pay' => $request->input('total_customer_due_pay') ?? null,








                'cash_total_additions_add' => $request->input('cash_total_additions_add') ?? null,
                'cash_total_additions_subtraction' => $request->input('cash_total_additions_subtraction') ?? null,
                'branch_id' => auth()->user()->branch_id,
                'created_by' => auth()->user()->id,
                'daily_period' => date("Ymd"),
            ]);



            DB::commit();

            return response()->json(['message' => 'Cash Balance data stored successfully.', 'cash_balance' => $cash_balance], 201);
        } catch (\Exception $e) {
            // Rollback the transaction on error
            DB::rollBack();

            return response()->json(['message' => 'Error storing Cash Balance data: ' . $e->getMessage()], 500);
        }
    }

    /**
     * Get today's cash balance. from 8/21/2025
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function today_cash_balance()
    {
        try {
            $branch_id = auth()->user()->branch_id;
            $lastBalance = CashBalance::where('branch_id', $branch_id)->latest('id')->first();

            $fromDate = $lastBalance ? Carbon::parse($lastBalance->created_at) : Carbon::now();
            $toDate = Carbon::now();


            $data['cash_opening_amount'] = isset($lastBalance) && $lastBalance->type == 1 ? $lastBalance->cash_opening_amount : 0;



            $cash_sales = Sales::where('branch_id', $branch_id)
                ->when($fromDate->equalTo($toDate), function ($query) use ($fromDate) {
                    $query->where('verified_at', $fromDate);
                }, function ($query) use ($fromDate, $toDate) {
                    $query->whereBetween('verified_at', [$fromDate, $toDate]);
                })
                ->where('verify_status', 1)

                ->get();


            $data['cash_sales'] =  $cash_sales->sum('paid_amount');

            // for rifat vai show start
            $data['sales_cash_amount'] =   $data['cash_sales'];
            $data['sales_total_amount'] =  $cash_sales->sum('total');
            $data['sales_amount_due'] =  $cash_sales->sum('amount_due');
            // for rifat vai show end





            $customerTransactions = CustomerTransaction::where('branch_id', $branch_id)
                ->where('transaction_type', 'receive')
                ->when($fromDate->equalTo($toDate), function ($query) use ($fromDate) {
                    $query->where('created_at', $fromDate);
                }, function ($query) use ($fromDate, $toDate) {
                    $query->whereBetween('created_at', [$fromDate, $toDate]);
                })
                ->get();

            $totalSaleTransactionAmount = $customerTransactions->sum('amount');

            // for rifat vai show
            $data['total_customer_due_received'] = $totalSaleTransactionAmount;
            // for rifat vai show end

            if ($customerTransactions->pluck('sale_id')->isNotEmpty()) {
                $saleIds = $customerTransactions->pluck('sale_id');

                $todaySaleIds = Sales::where('branch_id', $branch_id)
                    ->whereIn('id', $saleIds)
                    ->when($fromDate->equalTo($toDate), function ($query) use ($fromDate) {
                        $query->where('verified_at', $fromDate);
                    }, function ($query) use ($fromDate, $toDate) {
                        $query->whereBetween('verified_at', [$fromDate, $toDate]);
                    })
                    ->pluck('id');

                $effectedSaleAmount = $customerTransactions
                    ->whereIn('sale_id', $todaySaleIds)
                    ->sum('amount');

                $totalSaleTransactionAmount -= $effectedSaleAmount;

                // for rifat vai show start
                $data['sales_cash_amount'] -= $effectedSaleAmount;
                $data['sales_amount_due'] += $effectedSaleAmount;
                // for rifat vai show end
            }


            $data['cash_sales'] += $totalSaleTransactionAmount;











            // $data['cash_sales_return'] = SaleReturn::where('branch_id', $branch_id)
            //     ->when($fromDate->equalTo($toDate), function ($query) use ($fromDate) {
            //         $query->where('verified_at', $fromDate);
            //     }, function ($query) use ($fromDate, $toDate) {
            //         $query->whereBetween('verified_at', [$fromDate, $toDate]);
            //     })
            //     ->where('verify_status', 1)

            //     ->sum('paid_amount');





            $cash_sales_return = SaleReturn::where('branch_id', $branch_id)
                ->when($fromDate->equalTo($toDate), function ($query) use ($fromDate) {
                    $query->where('verified_at', $fromDate);
                }, function ($query) use ($fromDate, $toDate) {
                    $query->whereBetween('verified_at', [$fromDate, $toDate]);
                })
                ->where('verify_status', 1)

                ->get();


            $data['cash_sales_return'] =  $cash_sales_return->sum('paid_amount');

            // for rifat vai show start
            $data['sales_return_cash_amount'] =   $data['cash_sales_return'];
            $data['sales_return_total_amount'] =  $cash_sales_return->sum('total');
            $data['sales_return_amount_due'] =  $cash_sales_return->sum('amount_due');
            // for rifat vai show end





            $customerTransactions = CustomerTransaction::where('branch_id', $branch_id)
                ->where('transaction_type', 'pay')
                ->when($fromDate->equalTo($toDate), function ($query) use ($fromDate) {
                    $query->where('created_at', $fromDate);
                }, function ($query) use ($fromDate, $toDate) {
                    $query->whereBetween('created_at', [$fromDate, $toDate]);
                })
                ->get();

            $totalSaleReturnTransactionAmount = $customerTransactions->sum('amount');

            // for rifat vai show
            $data['total_customer_due_pay'] = $totalSaleReturnTransactionAmount;
            // for rifat vai show end

            if ($customerTransactions->pluck('sale_return_id')->isNotEmpty()) {
                $saleReturnIds = $customerTransactions->pluck('sale_return_id');

                $todaySaleReturnIds = SaleReturn::where('branch_id', $branch_id)
                    ->whereIn('id', $saleReturnIds)
                    ->when($fromDate->equalTo($toDate), function ($query) use ($fromDate) {
                        $query->where('verified_at', $fromDate);
                    }, function ($query) use ($fromDate, $toDate) {
                        $query->whereBetween('verified_at', [$fromDate, $toDate]);
                    })
                    ->pluck('id');

                $effectedSaleAmount = $customerTransactions
                    ->whereIn('sale_return_id', $todaySaleReturnIds)
                    ->sum('amount');

                $totalSaleReturnTransactionAmount -= $effectedSaleAmount;

                // for rifat vai show start
                $data['sales_return_cash_amount'] -= $effectedSaleAmount;
                $data['sales_return_amount_due'] += $effectedSaleAmount;
                // for rifat vai show end
            }


            $data['cash_sales_return'] += $totalSaleReturnTransactionAmount;












































            // $customerReturnTransactions = CustomerTransaction::where('branch_id', $branch_id)
            //     ->where('transaction_type', 'return')
            //     ->when($fromDate->equalTo($toDate), function ($query) use ($fromDate) {
            //         $query->where('created_at', $fromDate);
            //     }, function ($query) use ($fromDate, $toDate) {
            //         $query->whereBetween('created_at', [$fromDate, $toDate]);
            //     })
            //     ->get();

            // $totalCustomerTransactionReturnAmount = 0;


            // if ($customerReturnTransactions->pluck('sale_id')->isNotEmpty()) {
            //     $saleIds = $customerReturnTransactions->pluck('sale_id');

            //     $todaySaleIds = Sales::where('branch_id', $branch_id)
            //         ->whereIn('id', $saleIds)
            //         ->when($fromDate->equalTo($toDate), function ($query) use ($fromDate) {
            //             $query->where('verified_at', $fromDate);
            //         }, function ($query) use ($fromDate, $toDate) {
            //             $query->whereBetween('verified_at', [$fromDate, $toDate]);
            //         })
            //         ->pluck('id');

            //     $effectedCustomerReturnAmount = $customerReturnTransactions
            //         ->whereIn('sale_id', $todaySaleIds)
            //         ->sum('amount');

            //     $totalCustomerTransactionReturnAmount += $effectedCustomerReturnAmount;

            //     // for rifat vai show start
            //     $data['sales_cash_amount'] -= $effectedCustomerReturnAmount;
            //     $data['sales_amount_due'] += $effectedCustomerReturnAmount;
            //     // for rifat vai show end
            // }
            // $data['cash_sales'] -= $totalCustomerTransactionReturnAmount;



            $data['getis_received'] = MrrTransaction::where('branch_id', $branch_id)
                ->where('transaction_type', 'receive')
                ->when($fromDate->equalTo($toDate), function ($query) use ($fromDate) {
                    $query->where('created_at', $fromDate);
                }, function ($query) use ($fromDate, $toDate) {
                    $query->whereBetween('created_at', [$fromDate, $toDate]);
                })
                ->sum('amount');

            $data['getis_paid'] = MrrTransaction::where('branch_id', $branch_id)
                ->where('transaction_type', 'pay')
                ->when($fromDate->equalTo($toDate), function ($query) use ($fromDate) {
                    $query->where('created_at', $fromDate);
                }, function ($query) use ($fromDate, $toDate) {
                    $query->whereBetween('created_at', [$fromDate, $toDate]);
                })
                ->sum('amount');





            //cash purchased and supplier paid
            $cash_purchased = Purchase::where('branch_id', $branch_id)
                ->when($fromDate->equalTo($toDate), function ($query) use ($fromDate) {
                    $query->where('verified_at', $fromDate);
                }, function ($query) use ($fromDate, $toDate) {
                    $query->whereBetween('verified_at', [$fromDate, $toDate]);
                })
                ->where('verify_status', 1)
                ->get();


            $data['cash_purchased'] =  $cash_purchased->sum('paid_amount');

            // for rifat vai show start
            $data['purchase_cash_amount'] =   $data['cash_purchased'];
            $data['purchase_total_amount'] =  $cash_purchased->sum('total');
            $data['purchase_amount_due'] =  $cash_purchased->sum('amount_due');
            // for rifat vai show end






            $supplierTransactions = SupplierTransaction::where('branch_id', $branch_id)
                ->where('transaction_type', 'pay')
                ->when($fromDate->equalTo($toDate), function ($query) use ($fromDate) {
                    $query->where('created_at', $fromDate);
                }, function ($query) use ($fromDate, $toDate) {
                    $query->whereBetween('created_at', [$fromDate, $toDate]);
                })
                ->get();

            $totalTransactionAmount = $supplierTransactions->sum('amount');
            // for rifat vai show
            $data['total_purchase_due_paid'] = $totalTransactionAmount;
            // for rifat vai show end

            if ($supplierTransactions->pluck('purchase_id')->isNotEmpty()) {
                $purchaseIds = $supplierTransactions->pluck('purchase_id');

                $todayPurchaseIds = Purchase::where('branch_id', $branch_id)
                    ->whereIn('id', $purchaseIds)
                    ->when($fromDate->equalTo($toDate), function ($query) use ($fromDate) {
                        $query->where('verified_at', $fromDate);
                    }, function ($query) use ($fromDate, $toDate) {
                        $query->whereBetween('verified_at', [$fromDate, $toDate]);
                    })
                    ->pluck('id');

                $effectedAmount = $supplierTransactions
                    ->whereIn('purchase_id', $todayPurchaseIds)
                    ->sum('amount');

                $totalTransactionAmount -= $effectedAmount;

                // for rifat vai show start
                $data['purchase_cash_amount'] -= $effectedAmount;
                $data['purchase_amount_due'] += $effectedAmount;
                // for rifat vai show end
            }


            $data['cash_purchased'] += $totalTransactionAmount;








            //cash purchased Return and supplier Received
            $cash_purchase_return = PurchaseReturn::where('branch_id', $branch_id)
                ->when($fromDate->equalTo($toDate), function ($query) use ($fromDate) {
                    $query->where('verified_at', $fromDate);
                }, function ($query) use ($fromDate, $toDate) {
                    $query->whereBetween('verified_at', [$fromDate, $toDate]);
                })
                ->where('verify_status', 1)
                ->get();


            $data['cash_purchase_return'] =  $cash_purchase_return->sum('paid_amount');

            // for rifat vai show start
            $data['purchase_return_cash_amount'] =   $data['cash_purchase_return'];
            $data['purchase_return_total_amount'] =  $cash_purchase_return->sum('total');
            $data['purchase_return_amount_due'] =  $cash_purchase_return->sum('amount_due');
            // for rifat vai show end






            $supplierTransactions = SupplierTransaction::where('branch_id', $branch_id)
                ->where('transaction_type', 'receive')
                ->when($fromDate->equalTo($toDate), function ($query) use ($fromDate) {
                    $query->where('created_at', $fromDate);
                }, function ($query) use ($fromDate, $toDate) {
                    $query->whereBetween('created_at', [$fromDate, $toDate]);
                })
                ->get();

            $totalTransactionAmount = $supplierTransactions->sum('amount');
            // for rifat vai show
            $data['total_purchase_return_due_receive'] = $totalTransactionAmount;
            // for rifat vai show end

            if ($supplierTransactions->pluck('purchase_return_id')->isNotEmpty()) {
                $purchaseReturnIds = $supplierTransactions->pluck('purchase_return_id');

                $todayPurchaseReturnIds = PurchaseReturn::where('branch_id', $branch_id)
                    ->whereIn('id', $purchaseReturnIds)
                    ->when($fromDate->equalTo($toDate), function ($query) use ($fromDate) {
                        $query->where('verified_at', $fromDate);
                    }, function ($query) use ($fromDate, $toDate) {
                        $query->whereBetween('verified_at', [$fromDate, $toDate]);
                    })
                    ->pluck('id');

                $effectedAmount = $supplierTransactions
                    ->whereIn('purchase_return_id', $todayPurchaseReturnIds)
                    ->sum('amount');

                $totalTransactionAmount -= $effectedAmount;

                // for rifat vai show start
                $data['purchase_return_cash_amount'] -= $effectedAmount;
                $data['purchase_return_amount_due'] += $effectedAmount;
                // for rifat vai show end
            }


            $data['cash_purchase_return'] += $totalTransactionAmount;


































            // $supplierReturnTransactions = SupplierTransaction::where('branch_id', $branch_id)
            //     ->where('transaction_type', 'return')
            //     ->when($fromDate->equalTo($toDate), function ($query) use ($fromDate) {
            //         $query->where('created_at', $fromDate);
            //     }, function ($query) use ($fromDate, $toDate) {
            //         $query->whereBetween('created_at', [$fromDate, $toDate]);
            //     })
            //     ->get();

            // $totalTransactionReturnAmount = 0;


            // if ($supplierReturnTransactions->pluck('purchase_id')->isNotEmpty()) {
            //     $purchaseIds = $supplierReturnTransactions->pluck('purchase_id');

            //     $todayPurchaseIds = Purchase::where('branch_id', $branch_id)
            //         ->whereIn('id', $purchaseIds)
            //         ->when($fromDate->equalTo($toDate), function ($query) use ($fromDate) {
            //             $query->where('verified_at', $fromDate);
            //         }, function ($query) use ($fromDate, $toDate) {
            //             $query->whereBetween('verified_at', [$fromDate, $toDate]);
            //         })
            //         ->pluck('id');

            //     $effectedReturnAmount = $supplierReturnTransactions
            //         ->whereIn('purchase_id', $todayPurchaseIds)
            //         ->sum('amount');

            //     $totalTransactionReturnAmount += $effectedReturnAmount;

            //     // for rifat vai show start
            //     $data['purchase_cash_amount'] -= $effectedReturnAmount;
            //     $data['purchase_amount_due'] += $effectedReturnAmount;
            //     // for rifat vai show end
            // }
            // $data['cash_purchased'] -= $totalTransactionReturnAmount;






            // $data['cash_purchase_return'] = PurchaseReturn::where('branch_id', $branch_id)
            //     ->when($fromDate->equalTo($toDate), function ($query) use ($fromDate) {
            //         $query->where('verified_at', $fromDate);
            //     }, function ($query) use ($fromDate, $toDate) {
            //         $query->whereBetween('verified_at', [$fromDate, $toDate]);
            //     })
            //     ->where('verify_status', 1)

            //     ->sum('paid_amount');


            $data['cash_total_additions_add'] =  AdditionalCash::where('branch_id', $branch_id)
                ->where('type', 1)
                ->when($fromDate->equalTo($toDate), function ($query) use ($fromDate) {
                    $query->where('created_at', $fromDate);
                }, function ($query) use ($fromDate, $toDate) {
                    $query->whereBetween('created_at', [$fromDate, $toDate]);
                })
                ->sum(DB::raw('amount'));

            $data['cash_total_additions_subtraction'] =  AdditionalCash::where('branch_id', $branch_id)
                ->where('type', 0)
                ->when($fromDate->equalTo($toDate), function ($query) use ($fromDate) {
                    $query->where('created_at', $fromDate);
                }, function ($query) use ($fromDate, $toDate) {
                    $query->whereBetween('created_at', [$fromDate, $toDate]);
                })
                ->sum(DB::raw('amount'));

            $data['cash_total_additions'] = $data['cash_total_additions_add'] - $data['cash_total_additions_subtraction'];




            $data['cash_total_subtraction_and_expense'] =  Expense::where('branch_id', $branch_id)
                ->when($fromDate->equalTo($toDate), function ($query) use ($fromDate) {
                    $query->where('created_at', $fromDate);
                }, function ($query) use ($fromDate, $toDate) {
                    $query->whereBetween('created_at', [$fromDate, $toDate]);
                })
                ->sum(DB::raw('amount'));

            return response()->json(['data' => $data], 201);
        } catch (Exception $e) {
            return $this->responseWithError($e->getMessage());
        }
    }
    // public function today_cash_balance()
    // {
    //     try {
    //         $branch_id = auth()->user()->branch_id;
    //         $lastBalance = CashBalance::where('branch_id', $branch_id)->latest('id')->first();

    //         $fromDate = $lastBalance ? Carbon::parse($lastBalance->created_at) : Carbon::now();
    //         $toDate = Carbon::now();


    //         $data['cash_opening_amount'] = isset($lastBalance) && $lastBalance->type == 1 ? $lastBalance->cash_opening_amount : 0;



    //         $cash_sales = Sales::where('branch_id', $branch_id)
    //             ->when($fromDate->equalTo($toDate), function ($query) use ($fromDate) {
    //                 $query->where('verified_at', $fromDate);
    //             }, function ($query) use ($fromDate, $toDate) {
    //                 $query->whereBetween('verified_at', [$fromDate, $toDate]);
    //             })
    //             ->where('verify_status', 1)

    //             ->get();


    //         $data['cash_sales'] =  $cash_sales->sum('paid_amount');

    //         // for rifat vai show start
    //         $data['sales_cash_amount'] =   $data['cash_sales'];
    //         $data['sales_total_amount'] =  $cash_sales->sum('total');
    //         $data['sales_amount_due'] =  $cash_sales->sum('amount_due');
    //         // for rifat vai show end

    //         $data['cash_sales_return'] = SaleReturn::where('branch_id', $branch_id)
    //             ->when($fromDate->equalTo($toDate), function ($query) use ($fromDate) {
    //                 $query->where('verified_at', $fromDate);
    //             }, function ($query) use ($fromDate, $toDate) {
    //                 $query->whereBetween('verified_at', [$fromDate, $toDate]);
    //             })
    //             ->where('verify_status', 1)

    //             ->sum('paid_amount');



    //         $customerTransactions = CustomerTransaction::where('branch_id', $branch_id)
    //             ->where('transaction_type', 'receive')
    //             ->when($fromDate->equalTo($toDate), function ($query) use ($fromDate) {
    //                 $query->where('created_at', $fromDate);
    //             }, function ($query) use ($fromDate, $toDate) {
    //                 $query->whereBetween('created_at', [$fromDate, $toDate]);
    //             })
    //             ->get();

    //         $totalSaleTransactionAmount = $customerTransactions->sum('amount');

    //         // for rifat vai show
    //         $data['total_customer_due_received'] = $totalSaleTransactionAmount;
    //         // for rifat vai show end

    //         if ($customerTransactions->pluck('sale_id')->isNotEmpty()) {
    //             $saleIds = $customerTransactions->pluck('sale_id');

    //             $todaySaleIds = Sales::where('branch_id', $branch_id)
    //                 ->whereIn('id', $saleIds)
    //                 ->when($fromDate->equalTo($toDate), function ($query) use ($fromDate) {
    //                     $query->where('verified_at', $fromDate);
    //                 }, function ($query) use ($fromDate, $toDate) {
    //                     $query->whereBetween('verified_at', [$fromDate, $toDate]);
    //                 })
    //                 ->pluck('id');

    //             $effectedSaleAmount = $customerTransactions
    //                 ->whereIn('sale_id', $todaySaleIds)
    //                 ->sum('amount');

    //             $totalSaleTransactionAmount -= $effectedSaleAmount;

    //             // for rifat vai show start
    //             $data['sales_cash_amount'] -= $effectedSaleAmount;
    //             $data['sales_amount_due'] += $effectedSaleAmount;
    //             // for rifat vai show end
    //         }


    //         $data['cash_sales'] += $totalSaleTransactionAmount;




    //         $customerReturnTransactions = CustomerTransaction::where('branch_id', $branch_id)
    //             ->where('transaction_type', 'return')
    //             ->when($fromDate->equalTo($toDate), function ($query) use ($fromDate) {
    //                 $query->where('created_at', $fromDate);
    //             }, function ($query) use ($fromDate, $toDate) {
    //                 $query->whereBetween('created_at', [$fromDate, $toDate]);
    //             })
    //             ->get();

    //         $totalCustomerTransactionReturnAmount = 0;


    //         if ($customerReturnTransactions->pluck('sale_id')->isNotEmpty()) {
    //             $saleIds = $customerReturnTransactions->pluck('sale_id');

    //             $todaySaleIds = Sales::where('branch_id', $branch_id)
    //                 ->whereIn('id', $saleIds)
    //                 ->when($fromDate->equalTo($toDate), function ($query) use ($fromDate) {
    //                     $query->where('verified_at', $fromDate);
    //                 }, function ($query) use ($fromDate, $toDate) {
    //                     $query->whereBetween('verified_at', [$fromDate, $toDate]);
    //                 })
    //                 ->pluck('id');

    //             $effectedCustomerReturnAmount = $customerReturnTransactions
    //                 ->whereIn('sale_id', $todaySaleIds)
    //                 ->sum('amount');

    //             $totalCustomerTransactionReturnAmount += $effectedCustomerReturnAmount;

    //             // for rifat vai show start
    //             $data['sales_cash_amount'] -= $effectedCustomerReturnAmount;
    //             $data['sales_amount_due'] += $effectedCustomerReturnAmount;
    //             // for rifat vai show end
    //         }
    //         $data['cash_sales'] -= $totalCustomerTransactionReturnAmount;








    //         $data['getis_received'] = MrrTransaction::where('branch_id', $branch_id)
    //             ->where('transaction_type', 'receive')
    //             ->when($fromDate->equalTo($toDate), function ($query) use ($fromDate) {
    //                 $query->where('created_at', $fromDate);
    //             }, function ($query) use ($fromDate, $toDate) {
    //                 $query->whereBetween('created_at', [$fromDate, $toDate]);
    //             })
    //             ->sum('amount');






    //         $cash_purchased = Purchase::where('branch_id', $branch_id)
    //             ->when($fromDate->equalTo($toDate), function ($query) use ($fromDate) {
    //                 $query->where('verified_at', $fromDate);
    //             }, function ($query) use ($fromDate, $toDate) {
    //                 $query->whereBetween('verified_at', [$fromDate, $toDate]);
    //             })
    //             ->where('verify_status', 1)
    //             ->get();


    //         $data['cash_purchased'] =  $cash_purchased->sum('paid_amount');

    //         // for rifat vai show start
    //         $data['purchase_cash_amount'] =   $data['cash_purchased'];
    //         $data['purchase_total_amount'] =  $cash_purchased->sum('total');
    //         $data['purchase_amount_due'] =  $cash_purchased->sum('amount_due');
    //         // for rifat vai show end






    //         $supplierTransactions = SupplierTransaction::where('branch_id', $branch_id)
    //             ->where('transaction_type', 'pay')
    //             ->when($fromDate->equalTo($toDate), function ($query) use ($fromDate) {
    //                 $query->where('created_at', $fromDate);
    //             }, function ($query) use ($fromDate, $toDate) {
    //                 $query->whereBetween('created_at', [$fromDate, $toDate]);
    //             })
    //             ->get();

    //         $totalTransactionAmount = $supplierTransactions->sum('amount');
    //         // for rifat vai show
    //         $data['total_purchase_due_paid'] = $totalTransactionAmount;
    //         // for rifat vai show end

    //         if ($supplierTransactions->pluck('purchase_id')->isNotEmpty()) {
    //             $purchaseIds = $supplierTransactions->pluck('purchase_id');

    //             $todayPurchaseIds = Purchase::where('branch_id', $branch_id)
    //                 ->whereIn('id', $purchaseIds)
    //                 ->when($fromDate->equalTo($toDate), function ($query) use ($fromDate) {
    //                     $query->where('verified_at', $fromDate);
    //                 }, function ($query) use ($fromDate, $toDate) {
    //                     $query->whereBetween('verified_at', [$fromDate, $toDate]);
    //                 })
    //                 ->pluck('id');

    //             $effectedAmount = $supplierTransactions
    //                 ->whereIn('purchase_id', $todayPurchaseIds)
    //                 ->sum('amount');

    //             $totalTransactionAmount -= $effectedAmount;

    //             // for rifat vai show start
    //             $data['purchase_cash_amount'] -= $effectedAmount;
    //             $data['purchase_amount_due'] += $effectedAmount;
    //             // for rifat vai show end
    //         }


    //         $data['cash_purchased'] += $totalTransactionAmount;





    //         $supplierReturnTransactions = SupplierTransaction::where('branch_id', $branch_id)
    //             ->where('transaction_type', 'return')
    //             ->when($fromDate->equalTo($toDate), function ($query) use ($fromDate) {
    //                 $query->where('created_at', $fromDate);
    //             }, function ($query) use ($fromDate, $toDate) {
    //                 $query->whereBetween('created_at', [$fromDate, $toDate]);
    //             })
    //             ->get();

    //         $totalTransactionReturnAmount = 0;


    //         if ($supplierReturnTransactions->pluck('purchase_id')->isNotEmpty()) {
    //             $purchaseIds = $supplierReturnTransactions->pluck('purchase_id');

    //             $todayPurchaseIds = Purchase::where('branch_id', $branch_id)
    //                 ->whereIn('id', $purchaseIds)
    //                 ->when($fromDate->equalTo($toDate), function ($query) use ($fromDate) {
    //                     $query->where('verified_at', $fromDate);
    //                 }, function ($query) use ($fromDate, $toDate) {
    //                     $query->whereBetween('verified_at', [$fromDate, $toDate]);
    //                 })
    //                 ->pluck('id');

    //             $effectedReturnAmount = $supplierReturnTransactions
    //                 ->whereIn('purchase_id', $todayPurchaseIds)
    //                 ->sum('amount');

    //             $totalTransactionReturnAmount += $effectedReturnAmount;

    //             // for rifat vai show start
    //             $data['purchase_cash_amount'] -= $effectedReturnAmount;
    //             $data['purchase_amount_due'] += $effectedReturnAmount;
    //             // for rifat vai show end
    //         }
    //         $data['cash_purchased'] -= $totalTransactionReturnAmount;



    //         $data['cash_purchase_return'] = PurchaseReturn::where('branch_id', $branch_id)
    //             ->when($fromDate->equalTo($toDate), function ($query) use ($fromDate) {
    //                 $query->where('verified_at', $fromDate);
    //             }, function ($query) use ($fromDate, $toDate) {
    //                 $query->whereBetween('verified_at', [$fromDate, $toDate]);
    //             })
    //             ->where('verify_status', 1)

    //             ->sum('paid_amount');


    //         $data['cash_total_additions_add'] =  AdditionalCash::where('branch_id', $branch_id)
    //             ->where('type', 1)
    //             ->when($fromDate->equalTo($toDate), function ($query) use ($fromDate) {
    //                 $query->where('created_at', $fromDate);
    //             }, function ($query) use ($fromDate, $toDate) {
    //                 $query->whereBetween('created_at', [$fromDate, $toDate]);
    //             })
    //             ->sum(DB::raw('amount'));

    //         $data['cash_total_additions_subtraction'] =  AdditionalCash::where('branch_id', $branch_id)
    //             ->where('type', 0)
    //             ->when($fromDate->equalTo($toDate), function ($query) use ($fromDate) {
    //                 $query->where('created_at', $fromDate);
    //             }, function ($query) use ($fromDate, $toDate) {
    //                 $query->whereBetween('created_at', [$fromDate, $toDate]);
    //             })
    //             ->sum(DB::raw('amount'));

    //         $data['cash_total_additions'] = $data['cash_total_additions_add'] - $data['cash_total_additions_subtraction'];




    //         $data['cash_total_subtraction_and_expense'] =  Expense::where('branch_id', $branch_id)
    //             ->when($fromDate->equalTo($toDate), function ($query) use ($fromDate) {
    //                 $query->where('created_at', $fromDate);
    //             }, function ($query) use ($fromDate, $toDate) {
    //                 $query->whereBetween('created_at', [$fromDate, $toDate]);
    //             })
    //             ->sum(DB::raw('amount'));

    //         return response()->json(['data' => $data], 201);
    //     } catch (Exception $e) {
    //         return $this->responseWithError($e->getMessage());
    //     }
    // }

    // public function today_cash_balance()
    // {

    //     try {
    //         $branch_id = auth()->user()->branch_id;
    //         $lastBalance = CashBalance::where('branch_id', $branch_id)->latest('id')->first();
    //         $data['cash_opening_amount'] = isset($lastBalance) && $lastBalance->type == 1 ? $lastBalance->cash_opening_amount : 0;

    //         $data['cash_sales'] = Sales::where('branch_id', $branch_id)
    //             // ->whereDate('created_at', Carbon::today())
    //             ->whereDate('created_at', '2025-01-24')
    //             ->where('verify_status', 1)
    //             ->whereHas('paymentMethod', function ($query) {
    //                 $query->where('name', 'Cash in Hand');
    //             })
    //             ->sum('paid_amount');

    //         $data['cash_sales_return'] = SaleReturn::where('branch_id', $branch_id)
    //             // ->whereDate('created_at', Carbon::today())
    //             ->whereDate('created_at', '2025-01-24')
    //             ->where('verify_status', 1)
    //             ->whereHas('paymentMethod', function ($query) {
    //                 $query->where('name', 'Cash in Hand');
    //             })
    //             ->sum('paid_amount');





    //         $customerTransactions = CustomerTransaction::where('transaction_type', 'receive')
    //             // ->whereDate('created_at', Carbon::today())
    //             ->whereDate('created_at', '2025-01-24')
    //             ->get();

    //         $totalSaleTransactionAmount = $customerTransactions->sum('amount');

    //         if ($customerTransactions->pluck('sale_id')->isNotEmpty()) {
    //             $saleIds = $customerTransactions->pluck('sale_id');

    //             $todaySaleIds = Sales::where('branch_id', $branch_id)
    //                 ->whereIn('id', $saleIds)
    //                 // ->whereDate('created_at', Carbon::today())
    //                 ->whereDate('created_at', '2025-01-24')
    //                 ->pluck('id');

    //             $effectedSaleAmount = $customerTransactions
    //                 ->whereIn('sale_id', $todaySaleIds)
    //                 ->sum('amount');

    //             $totalSaleTransactionAmount -= $effectedSaleAmount;
    //         }


    //         $data['cash_sales'] += $totalSaleTransactionAmount;








    //         $data['getis_received'] = MrrTransaction::where('transaction_type', 'receive')
    //             // ->whereDate('created_at', Carbon::today())
    //             ->whereDate('created_at', '2025-01-24')
    //             ->sum('amount');

    //         $data['cash_purchased'] = Purchase::where('branch_id', $branch_id)
    //             // ->whereDate('created_at', Carbon::today())
    //             ->whereDate('created_at', '2025-01-24')
    //             ->where('verify_status', 1)
    //             ->where('id', '>', '40')
    //             ->whereHas('paymentMethod', function ($query) {
    //                 $query->where('name', 'Cash in Hand');
    //             })
    //             ->sum('paid_amount');


    //         $supplierTransactions = SupplierTransaction::where('transaction_type', 'pay')
    //             // ->whereDate('created_at', Carbon::today())
    //             ->whereDate('created_at', '2025-01-24')
    //             ->get();

    //         $totalTransactionAmount = $supplierTransactions->sum('amount');

    //         if ($supplierTransactions->pluck('purchase_id')->isNotEmpty()) {
    //             $purchaseIds = $supplierTransactions->pluck('purchase_id');

    //             $todayPurchaseIds = Purchase::where('branch_id', $branch_id)
    //                 ->whereIn('id', $purchaseIds)
    //                 // ->whereDate('created_at', Carbon::today())
    //                 ->whereDate('created_at', '2025-01-24')
    //                 ->pluck('id');

    //             $effectedAmount = $supplierTransactions
    //                 ->whereIn('purchase_id', $todayPurchaseIds)
    //                 ->sum('amount');

    //             $totalTransactionAmount -= $effectedAmount;
    //         }


    //         $data['cash_purchased'] += $totalTransactionAmount;

    //         $data['cash_total_additions'] = 0;
    //         $data['cash_total_subtraction_and_expense'] =  Expense::where('branch_id', $branch_id)
    //             // ->whereDate('created_at', Carbon::today())
    //             ->whereDate('created_at', '2025-01-24')
    //             // ->whereHas('removeCashFromRegisters', function ($query) {
    //             //     $query->where('name', 'Cash in Hand');
    //             // })
    //             ->sum(DB::raw('amount'));
    //         // ->sum(DB::raw('amount + tax'));

    //         return response()->json(['data' => $data], 201);
    //     } catch (Exception $e) {
    //         return $this->responseWithError($e->getMessage());
    //     }
    // }



    public function previous_cash_balance()
    {
        try {
            $branch_id = auth()->user()->branch_id;
            $lastBalance = CashBalance::where('type', 0)->where('branch_id', $branch_id)->latest('id')->first();
            return response()->json(['previous_cash_balance' =>  $lastBalance], 201);
        } catch (Exception $e) {
            return $this->responseWithError($e->getMessage());
        }
    }
}
