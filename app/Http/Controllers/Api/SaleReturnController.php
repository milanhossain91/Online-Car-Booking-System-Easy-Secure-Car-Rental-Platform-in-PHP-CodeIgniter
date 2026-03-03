<?php

namespace App\Http\Controllers\Api;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Validator;
use App\Models\SaleReturnProduct;
use App\Models\SaleReturn;
use App\Models\SaleDetail;
use App\Models\PurchaseProduct;
use App\Models\Product;
use App\Models\StockBatch;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use App\Models\Customer;
use App\Models\CustomerTransaction;
use App\Models\SaleTransaction;
use App\Models\CustomerBalance;
use App\Models\Sales;
use Exception;


class SaleReturnController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        try {
            $perPage = 10; // Number of items per page, you can adjust as needed
            $sales = DB::table('sales')->paginate($perPage);

            if ($sales->isEmpty()) {
                throw new \Exception("No sales found");
            }

            // Fetch details for each sale
            foreach ($sales as $sale) {
                $details = DB::table('sale_details')->where('sale_id', $sale->id)->get();
                $sale->details = $details;
            }

            return response()->json($sales, 200);
        } catch (\Exception $e) {
            $data = [
                'status' => 'error',
                'message' => "Failed to fetch sales and error is: " . $e->getMessage()
            ];
            return response()->json($data, 400);
        }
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
        DB::beginTransaction();
        try {
            $saleReturnData = $request->except('sale_return_products');


            if (is_string($request->sale_return_products)) {
                $saleReturnProductsData = json_decode($request->sale_return_products, true);
            } else {
                $saleReturnProductsData = $request->sale_return_products;
            }


            $saleReturn = new SaleReturn();
            $saleReturn->sale_return_code = $this->generate_sale_return_code();
            $saleReturn->sale_return_date = $saleReturnData['sale_return_date'] ?? null;
            $saleReturn->note = $saleReturnData['note'] ?? null;
            $saleReturn->customer_id = $saleReturnData['customer_id'] ?? null;
            $saleReturn->customer_name = $saleReturnData['customer_name'] ?? null;
            $saleReturn->sub_total = $saleReturnData['sub_total'] ?? null;
            $saleReturn->total = $saleReturnData['total'] ?? null;
            $saleReturn->amount_due = $saleReturnData['amount_due'] ?? null;
            $saleReturn->paid_amount = $saleReturnData['paid_amount'] ?? null;
            $saleReturn->comment_on_receipt = $saleReturnData['comment_on_receipt'] ?? null;
            $saleReturn->item_tiers = $saleReturnData['item_tiers'] ?? null;
            $saleReturn->payment_method_id = $saleReturnData['payment_method_id'] ?? null;
            $saleReturn->branch_id = auth()->user()->branch_id ?? null;
            $saleReturn->discount_entire_sale_return = $saleReturnData['discount_entire_sale_return'] ?? null;
            $saleReturn->discount_all_item_by_percent = $saleReturnData['discount_all_item_by_percent'] ?? null;
            $saleReturn->discount_reason = $saleReturnData['discount_reason'] ?? null;
            $saleReturn->created_by = auth()->user()->id ?? null;
            $saleReturn->save();

            foreach ($saleReturnProductsData as $product) {


                $saleReturnProduct = new SaleReturnProduct();
                $saleReturnProduct->product_id = $product['product_id'] ?? null;
                $saleReturnProduct->product_name = $product['product_name'] ?? null;
                $saleReturnProduct->quantity = $product['quantity'] ?? null;
                $saleReturnProduct->price = $product['price'] ?? null;
                $saleReturnProduct->discount_percent = $product['discount_percent'] ?? null;
                $saleReturnProduct->total = $product['total'] ?? null;
                $saleReturnProduct->sale_return_id = $saleReturn->id ?? null;
                $saleReturnProduct->batch_no = $product['batch_no'] ?? null;
                $saleReturnProduct->purchase_id = $product['purchase_id'] ?? null;
                $saleReturnProduct->purchase_product_id = $product['purchase_product_id'] ?? null;
                $saleReturnProduct->save();
            }
            DB::commit();
            return response()->json(['message' => 'Sale Return created successfully', 'sale_return' => $saleReturn], 201);
        } catch (\Exception $e) {
            DB::rollBack();
            $data = [];
            $data['status'] = 'error';
            $data['message'] = "Failed to store data and error is.." . $e->getMessage();
            return response()->json($data, 400);
        }
    }


    private function generate_sale_return_code()
    {
        do {
            $sale_return_code = date('ymd') . rand(1000, 9999);
            $exists = SaleReturn::where('sale_return_code', $sale_return_code)->exists();
        } while ($exists);

        return $sale_return_code;
    }

    /**
     * Display the specified resource.
     */
    public function show($id)
    {

        try {
            $branchId = Auth::user()->branch_id;
            $sale = SaleReturn::with([
                'saleReturnProducts',
                'paymentMethod',
                // 'customer',
                'customer' => function ($query) use ($branchId) {
                    $query->with(['customerBalance' => function ($q) use ($branchId) {
                        $q->where('branch_id', $branchId);
                    }]);
                },
                'saleReturnUser.roles',
                'branch',
                'suspendRequestUser',
                'verifiedUser.roles'
            ])->where('id', $id)->first();

            $sale['previous_due_amount'] = 0;
            $sale['total_due_amount'] = 0;
            $sale['latest_due'] = null;


            // Extract balance safely from collection
            $balance = $sale->customer?->customerBalance->first(); // customerBalance is a collection
            $storeBalance = $balance?->store_account_balance ?? 0;
            $receivedAmount = $balance?->received_amount ?? 0;
            $netBalance = $storeBalance - $receivedAmount;

            $sale['total_due_amount'] = $netBalance - $sale->amount_due;
            // if ($sale->amount_due > 0 && $sale->verify_status != 1) {
            //     $sale['latest_due'] = [
            //         'id' => $sale->id,
            //         'amount_due' => $sale->amount_due,
            //         'created_at' => $sale->created_at,
            //     ];
            // } else
            if ($netBalance > 0 && isset($sale->customer_id)) {
                $sale['latest_due'] = Sales::select('id', 'amount_due', 'created_at')->where('verify_status', 1)
                    ->where('amount_due', '>', 0)
                    ->where('customer_id', $sale->customer_id)
                    ->where('branch_id', $branchId)
                    ->orderBy('created_at', 'desc')
                    ->first();
                $sale['total_due_amount'] = $netBalance;
            }

            // Calculate previous due safely
            $latestDueAmount = is_array($sale['latest_due'])
                ? ($sale['latest_due']['amount_due'] ?? 0)
                : ($sale['latest_due']->amount_due ?? 0);

            $sale['previous_due_amount'] = $sale['total_due_amount'] - $latestDueAmount;

            return response()->json($sale, 200);
        } catch (\Exception $e) {
            $data = [
                'status' => 'error',
                'message' => "Failed to fetch sale details and error is: " . $e->getMessage()
            ];
            return response()->json($data, 400);
        }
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
    public function update(Request $request, $id)
    {
        $validated = Validator::make($request->all(), [
            'sale_date' => 'required',
            'note' => 'required',
            'subtotal' => 'required',
            'vattotal' => 'required',
            'totalamount' => 'required',
            'discount' => 'required',
            'paidamount' => 'required',
            'dueamount' => 'required'
        ]);

        if ($validated->fails()) {
            return response([
                'message' => $validated->errors(),
                'status' => 'error'
            ], 200);
        }

        DB::beginTransaction();

        try {
            $sale = DB::table('sales')->where('id', $id)->first();

            if (!$sale) {
                throw new \Exception("Sale not found");
            }

            DB::table('sales')
                ->where('id', $id)
                ->update([
                    'sale_date' => $request->sale_date ?? $sale->sale_date,
                    'note' => $request->note ?? $sale->note,
                    'subtotal' => $request->subtotal ?? null,
                    'vattotal' => $request->vattotal ?? null,
                    'totalamount' => $request->totalamount ?? null,
                    'discount' => $request->discount ?? null,
                    'paidamount' => $request->paidamount ?? null,
                    'dueamount' => $request->dueamount ?? null,
                    'customer_id' => $request->customer_id ?? null,
                    'updated_at' => now()
                ]);

            DB::table('sale_details')->where('sale_id', $id)->delete();

            if (isset($request->SalesDetails)) {
                $salesDetails = json_decode($request->SalesDetails);
                foreach ($salesDetails as $info) {
                    DB::table('sale_details')->insert([
                        'sale_id' => $id,
                        'product_id' => $info->product_id ?? null,
                        'quantity' => $info->quantity ?? null,
                        'price' => $info->price,
                        'created_at' => now(),
                        'updated_at' => now()
                    ]);
                }
            }

            $data['status'] = 'success';
            $data['message'] = "Data Updated Successfully";

            DB::commit();
            return response()->json($data, 200);
        } catch (\Exception $e) {
            DB::rollBack();
            $data = [];
            $data['status'] = 'error';
            $data['message'] = "Failed to update data and error is.." . $e->getMessage();
            return response()->json($data, 400);
        }
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy($id)
    {
        DB::beginTransaction();

        try {
            // Check if the sale exists
            $sale = DB::table('sales')->where('id', $id)->first();

            if (!$sale) {
                throw new \Exception("Sale not found");
            }

            // Delete sale details first
            DB::table('sale_details')->where('sale_id', $id)->delete();

            // Delete the sale
            DB::table('sales')->where('id', $id)->delete();

            $data['status'] = 'success';
            $data['message'] = "Sale Deleted Successfully";

            DB::commit();
            return response()->json($data, 200);
        } catch (\Exception $e) {
            DB::rollBack();
            $data = [
                'status' => 'error',
                'message' => "Failed to delete sale and error is: " . $e->getMessage()
            ];
            return response()->json($data, 400);
        }
    }

    // public function search(Request $request)
    // {
    //     $term = $request->term;
    //     $branchId = $request->branch_id;

    //     if (!isset($branchId)) {
    //         return [];
    //     }

    //     $products = Product::with([
    //         'category',
    //         'supplier',
    //         'packSize',
    //         'productVariationAttributes',
    //         'productVariations',
    //         'productPrices',
    //         'productInventories',
    //         'productLocations',
    //         'productImages',
    //         'stockBatches' => function ($query) use ($branchId) {
    //             $query->whereHas('purchase', function ($purchaseQuery) use ($branchId) {
    //                 $purchaseQuery->where('branch_id', $branchId);
    //             });
    //         }
    //     ])
    //         ->where(function ($query) use ($term) {
    //             $query->where('products.name', 'LIKE', '%' . $term . '%')
    //                 ->orWhere('products.id', 'LIKE', '%' . $term . '%')
    //                 ->orWhereHas('category', function ($newQuery) use ($term) {
    //                     $newQuery->where('name', 'LIKE', '%' . $term . '%');
    //                 });
    //         })
    //         ->whereHas('stockBatches', function ($query) use ($branchId) {
    //             $query->whereHas('purchase', function ($purchaseQuery) use ($branchId) {
    //                 $purchaseQuery->where('branch_id', $branchId);
    //             });
    //         })
    //         ->orderBy('products.id', 'ASC')
    //         ->distinct()
    //         ->get();


    //     return $products;
    // }

    // public function search(Request $request)
    // {
    //     $term = $request->term;


    //     if (!isset($request->branch_id)) {
    //         return [];
    //     }
    //     // $products = Product::join('stock_batches', 'stock_batches.product_id', '=', 'products.id')
    //     //     ->with('category', 'supplier', 'packSize', 'productVariationAttributes', 'productVariations', 'productPrices', 'productInventories', 'productLocations', 'productImages')
    //     //     ->where(function ($query) use ($term) {
    //     //         $query->where('products.name', 'LIKE', '%' . $term . '%')
    //     //             ->orWhere('products.id', 'LIKE', '%' . $term . '%')
    //     //             ->orWhereHas('category', function ($newQuery) use ($term) {
    //     //                 $newQuery->where('name', 'LIKE', '%' . $term . '%');
    //     //             });
    //     //     })
    //     //     ->orderBy('products.id', 'ASC')
    //     //     ->distinct()
    //     //     ->get(['products.*']);


    //     $products = Product::with([
    //         'category',
    //         'supplier',
    //         'packSize',
    //         'productVariationAttributes',
    //         'productVariations',
    //         'productPrices',
    //         'productInventories',
    //         'productLocations',
    //         'productImages',
    //         'stockBatches'
    //     ])
    //         ->where(function ($query) use ($term) {
    //             $query->where('products.name', 'LIKE', '%' . $term . '%')
    //                 ->orWhere('products.id', 'LIKE', '%' . $term . '%')
    //                 ->orWhereHas('category', function ($newQuery) use ($term) {
    //                     $newQuery->where('name', 'LIKE', '%' . $term . '%');
    //                 });
    //         })
    //         ->whereHas('stockBatches')
    //         ->orderBy('products.id', 'ASC')
    //         ->distinct()
    //         ->get();

    //     return $products;
    // }
    public function productsWithGeneric($generic_id, $branch_id)
    {


        if (!isset($branchId)) {
            return [];
        }



        $products = Product::with([
            'category',
            'supplier',
            'packSize',
            'productVariationAttributes',
            'productVariations',
            'productPrices',
            'productInventories',
            'productLocations',
            'productImages',
            'stockBatches' => function ($query) use ($branch_id) {
                $query->whereHas('purchase', function ($purchaseQuery) use ($branch_id) {
                    $purchaseQuery->where('branch_id', $branch_id);
                })
                    ->where('balanced_quantity', '>', 0);
            }
        ])
            ->where('products.generic_id', $generic_id)
            ->whereHas('stockBatches', function ($query) use ($branch_id) {
                $query->whereHas('purchase', function ($purchaseQuery) use ($branch_id) {
                    $purchaseQuery->where('branch_id', $branch_id);
                })
                    ->where('balanced_quantity', '>', 0);
            })
            ->orderBy('products.id', 'ASC')
            ->distinct()
            ->get();

        return $products;
    }

    public function verifySaleReturnList(Request $request)
    {

        $search = $request->input('search', '');
        $perPage = $request->input('paginate', 10);

        $query = SaleReturn::with([
            'customer',
            'suspendRequestUser',
            'saleReturnProducts.products' => function ($query) {
                $query->with([
                    'category',
                    'supplier',
                    'packSize',
                    'productVariationAttributes',
                    'productVariations',
                    'productPrices',
                    'productInventories',
                    'productLocations',
                    'productImages'
                ]);
            },
            'paymentMethod',
            'saleReturnUser'
        ])
            ->where('branch_id', auth()->user()->branch_id)
            ->where(function ($query) {
                $query->where('verify_status', 0)
                    ->orWhereNull('verify_status');
            })->latest('id');

        // Filter by today's date
        // $today = Carbon::today();
        // $query->whereDate('sale_date', $today);

        if ($search) {
            $query->where('item_tiers', 'LIKE', '%' . $search . '%')
                ->orWhere('note', 'LIKE', '%' . $search . '%');
        }

        $sales = $query->paginate($perPage);

        return $sales;
    }

    public function allSaleReturnsPaginated(Request $request)
    {
        $search = $request->input('search', '');

        $query = SaleReturn::with('saleReturnProducts', 'paymentMethod', 'saleReturnUser', 'customer', 'branch')
            ->where('verify_status', '!=', 2)
            ->where('branch_id', auth()->user()->branch_id);

        if ($search) {
            $query->where('sale_return_code', 'LIKE', '%' . $search . '%')
                ->orWhere('note', 'LIKE', '%' . $search . '%');
        }
        $perPage = $request->input('paginate', 10);
        $sales = $query->latest()->paginate($perPage);

        return response()->json($sales);
    }
    public function verified($id, Request $request)
    {
        DB::beginTransaction();
        try {
            $saleReturn = SaleReturn::findOrFail($id);
            if (isset($saleReturn->verify_status) && $saleReturn->verify_status != '0') {
                return response()->json(['success' => false, 'message' => 'Sale Return cannot be Verified Because already Action Done']);
            }

            //for rifat vai start 
            SaleTransaction::create(
                [
                    'customer_id' => $saleReturn->customer_id ?? null,
                    'sale_id' => null,
                    'sale_return_id' => $id,
                    'cash_amount' => null,
                    'due_amount' => null,
                    'receive_amount' => null,
                    'due_return_amount' => $request->amount_due ?? null,
                    'remarks' => $request->note ?? null,
                    'created_by' => Auth::id() ?? null,
                    'branch_id' => auth()->user()->branch_id,
                    'cash_return_amount' => $request->paid_amount ?? null,
                    'transaction_type' => 'return',
                ]
            );
            //for rifat vai end

            if (isset($saleReturn->customer_id) && ($request->amount_due > 0)) {


                $balance = CustomerBalance::where('customer_id', $saleReturn->customer_id)
                    ->where('branch_id', auth()->user()->branch_id)
                    ->first();

                if (!$balance) {
                    $balance = CustomerBalance::updateOrCreate(
                        [
                            'customer_id' => $saleReturn->customer_id,
                            'branch_id' => auth()->user()->branch_id,
                        ],
                        [
                            'store_account_balance' => 0,
                            'received_amount' => 0,
                        ]
                    );
                }

                $balance->store_account_balance -= $request->amount_due;
                $balance->save();

                CustomerTransaction::create([
                    'customer_id' => $saleReturn->customer_id,
                    // 'sale_id' => $sale->id,
                    'sale_return_id' => $id,
                    'transaction_type' => 'return',
                    'amount' => $request->amount_due,
                    'transaction_date' => Carbon::now()->toDateString(),
                    'created_by' => auth()->user()->id,
                    'branch_id' => auth()->user()->branch_id,
                ]);




                // $sales = Sales::where('verify_status', 1)
                //     ->where('amount_due', '>', 0)
                //     ->where('customer_id', $saleReturn->customer_id)
                //     ->where('branch_id', auth()->user()->branch_id)
                //     ->get();



                // $sales_due_amount = $sales->sum('amount_due');






                // $receivedAmount = $request->amount_due;
                // $totalReceivedAmount = $receivedAmount;

                // if ($sales->count() > 0) {

                //     foreach ($sales as $sale) {
                //         if ($receivedAmount <= 0) {
                //             break;
                //         }

                //         // $currentDueAmount = isset($idWiseSaleDueData[$sale->id][0]['pay_balance']) ?
                //         //     $idWiseSaleDueData[$sale->id][0]['pay_balance'] : $sale->amount_due;
                //         $currentDueAmount =  $sale->amount_due;

                //         if ($currentDueAmount >= $receivedAmount) {


                //             $sale->amount_due -= $receivedAmount;
                //             $sale->paid_amount += $receivedAmount;
                //             $sale->update();

                //             CustomerTransaction::create([
                //                 'customer_id' => $saleReturn->customer_id,
                //                 'sale_id' => $sale->id,
                //                 'sale_return_id' => $id,
                //                 'transaction_type' => 'return',
                //                 'amount' => $receivedAmount,
                //                 'transaction_date' => Carbon::now()->toDateString(),
                //                 'created_by' => auth()->user()->id,
                //                 'branch_id' => auth()->user()->branch_id,
                //             ]);
                //             //for rifat vai start 
                //             SaleTransaction::create(
                //                 [
                //                     'customer_id' => $saleReturn->customer_id ?? null,
                //                     'sale_id' => $sale->id ?? null,
                //                     'sale_return_id' => $id,
                //                     'cash_amount' => null,
                //                     'due_amount' => null,
                //                     'receive_amount' => null,
                //                     'due_return_amount' => null,
                //                     'remarks' =>  null,
                //                     'created_by' => Auth::id() ?? null,
                //                     'branch_id' => auth()->user()->branch_id,
                //                     'cash_return_amount' => null,
                //                     'transaction_type' => 'return_pay',
                //                     'return_due_adjustment' => $receivedAmount,
                //                 ]
                //             );
                //             //for rifat vai end

                //             $receivedAmount = 0;
                //         } else {

                //             $sale->paid_amount += $currentDueAmount;
                //             $sale->amount_due = 0;
                //             $sale->update();

                //             CustomerTransaction::create([
                //                 'customer_id' => $saleReturn->customer_id,
                //                 'sale_id' => $sale->id,
                //                 'sale_return_id' => $id,
                //                 'transaction_type' => 'return',
                //                 'amount' => $currentDueAmount,
                //                 'transaction_date' => Carbon::now()->toDateString(),
                //                 'created_by' => auth()->user()->id,
                //                 'branch_id' => auth()->user()->branch_id,
                //             ]);

                //             //for rifat vai start 
                //             SaleTransaction::create(
                //                 [
                //                     'customer_id' => $saleReturn->customer_id ?? null,
                //                     'sale_id' => $sale->id ?? null,
                //                     'sale_return_id' => $id,
                //                     'cash_amount' => null,
                //                     'due_amount' => null,
                //                     'receive_amount' => null,
                //                     'due_return_amount' => null,
                //                     'remarks' =>  null,
                //                     'created_by' => Auth::id() ?? null,
                //                     'branch_id' => auth()->user()->branch_id,
                //                     'cash_return_amount' => null,
                //                     'transaction_type' => 'return_pay',
                //                     'return_due_adjustment' => $currentDueAmount,
                //                 ]
                //             );
                //             //for rifat vai end

                //             $receivedAmount -= $currentDueAmount;
                //         }
                //     }
                // }

                // if ($totalReceivedAmount > $sales_due_amount) {

                //     CustomerTransaction::create([
                //         'sale_return_id' => $id,
                //         'customer_id' => $saleReturn->customer_id,
                //         'transaction_type' => 'return',
                //         'amount' => $totalReceivedAmount - $sales_due_amount,
                //         'transaction_date' => Carbon::now()->toDateString(),
                //         'created_by' => auth()->user()->id,
                //         'branch_id' => auth()->user()->branch_id,
                //     ]);

                //     //for rifat vai start 
                //     SaleTransaction::create(
                //         [
                //             'customer_id' => $saleReturn->customer_id ?? null,
                //             'sale_id' => null,
                //             'sale_return_id' => $id,
                //             'cash_amount' => null,
                //             'due_amount' => null,
                //             'receive_amount' => null,
                //             'due_return_amount' => null,
                //             'remarks' =>  null,
                //             'created_by' => Auth::id() ?? null,
                //             'branch_id' => auth()->user()->branch_id,
                //             'cash_return_amount' => null,
                //             'transaction_type' => 'return_pay',
                //             'return_due_adjustment' => $totalReceivedAmount - $sales_due_amount,
                //         ]
                //     );
                //     //for rifat vai end
                // }
            }

            $saleReturn->update([
                'verify_status' => 1,
                'amount_due' => $request->amount_due,
                'paid_amount' =>  $request->paid_amount,
                'payment_method_id' =>  $request->payment_method_id,
                'note' =>  $request->note,
                'verified_by' => Auth::id() ?? null,
                'verified_at' => now(),
            ]);





            foreach ($saleReturn->saleReturnProducts()->get() as $saleReturnProduct) {
                $stock_batch = new StockBatch();
                $stock_batch->product_id = $saleReturnProduct->product_id;
                $stock_batch->batch_no = $saleReturnProduct->batch_no;
                $stock_batch->expiry_date = $saleReturnProduct->expiry_date;
                $stock_batch->sale_return_id = $id;
                $stock_batch->sale_return_product_id = $saleReturnProduct->id;
                $stock_batch->received_quantity = $saleReturnProduct->quantity;
                $stock_batch->balanced_quantity = $saleReturnProduct->quantity;
                $stock_batch->branch_id = auth()->user()->branch_id;
                $stock_batch->save();
            }



            // Commit the transaction
            DB::commit();

            return response()->json(['success' => true, 'message' => 'Sale Return Verified successfully', 'sale_return' => $saleReturn]);
        } catch (\Exception $e) {
            // Rollback the transaction on error
            DB::rollBack();

            return response()->json(['success' => false, 'message' => 'Error Verified Sale Return', 'error' => $e->getMessage()]);
        }
    }
    // public function verified($id, Request $request)
    // {
    //     DB::beginTransaction();
    //     try {
    //         $saleReturn = SaleReturn::findOrFail($id);
    //         if (isset($saleReturn->verify_status) && $saleReturn->verify_status != '0') {
    //             return response()->json(['success' => false, 'message' => 'Sale Return cannot be Verified Because already Action Done']);
    //         }

    //         //for rifat vai start 
    //         SaleTransaction::create(
    //             [
    //                 'customer_id' => $saleReturn->customer_id ?? null,
    //                 'sale_id' => null,
    //                 'sale_return_id' => $id,
    //                 'cash_amount' => null,
    //                 'due_amount' => null,
    //                 'receive_amount' => null,
    //                 'due_return_amount' => $request->amount_due ?? null,
    //                 'remarks' => $request->note ?? null,
    //                 'created_by' => Auth::id() ?? null,
    //                 'branch_id' => auth()->user()->branch_id,
    //                 'cash_return_amount' => $request->paid_amount ?? null,
    //                 'transaction_type' => 'return',
    //             ]
    //         );
    //         //for rifat vai end

    //         if (isset($saleReturn->customer_id) && ($request->amount_due > 0)) {


    //             $balance = CustomerBalance::where('customer_id', $saleReturn->customer_id)
    //                 ->where('branch_id', auth()->user()->branch_id)
    //                 ->first();

    //             if (!$balance) {
    //                 $balance = CustomerBalance::updateOrCreate(
    //                     [
    //                         'customer_id' => $saleReturn->customer_id,
    //                         'branch_id' => auth()->user()->branch_id,
    //                     ],
    //                     [
    //                         'store_account_balance' => 0,
    //                         'received_amount' => 0,
    //                     ]
    //                 );
    //             }

    //             $balance->received_amount += $request->amount_due;
    //             $balance->save();




    //             $sales = Sales::where('verify_status', 1)
    //                 ->where('amount_due', '>', 0)
    //                 ->where('customer_id', $saleReturn->customer_id)
    //                 ->where('branch_id', auth()->user()->branch_id)
    //                 ->get();



    //             $sales_due_amount = $sales->sum('amount_due');






    //             $receivedAmount = $request->amount_due;
    //             $totalReceivedAmount = $receivedAmount;

    //             if ($sales->count() > 0) {

    //                 foreach ($sales as $sale) {
    //                     if ($receivedAmount <= 0) {
    //                         break;
    //                     }

    //                     // $currentDueAmount = isset($idWiseSaleDueData[$sale->id][0]['pay_balance']) ?
    //                     //     $idWiseSaleDueData[$sale->id][0]['pay_balance'] : $sale->amount_due;
    //                     $currentDueAmount =  $sale->amount_due;

    //                     if ($currentDueAmount >= $receivedAmount) {


    //                         $sale->amount_due -= $receivedAmount;
    //                         $sale->paid_amount += $receivedAmount;
    //                         $sale->update();

    //                         CustomerTransaction::create([
    //                             'customer_id' => $saleReturn->customer_id,
    //                             'sale_id' => $sale->id,
    //                             'sale_return_id' => $id,
    //                             'transaction_type' => 'return',
    //                             'amount' => $receivedAmount,
    //                             'transaction_date' => Carbon::now()->toDateString(),
    //                             'created_by' => auth()->user()->id,
    //                             'branch_id' => auth()->user()->branch_id,
    //                         ]);
    //                         //for rifat vai start 
    //                         SaleTransaction::create(
    //                             [
    //                                 'customer_id' => $saleReturn->customer_id ?? null,
    //                                 'sale_id' => $sale->id ?? null,
    //                                 'sale_return_id' => $id,
    //                                 'cash_amount' => null,
    //                                 'due_amount' => null,
    //                                 'receive_amount' => null,
    //                                 'due_return_amount' => null,
    //                                 'remarks' =>  null,
    //                                 'created_by' => Auth::id() ?? null,
    //                                 'branch_id' => auth()->user()->branch_id,
    //                                 'cash_return_amount' => null,
    //                                 'transaction_type' => 'return_pay',
    //                                 'return_due_adjustment' => $receivedAmount,
    //                             ]
    //                         );
    //                         //for rifat vai end

    //                         $receivedAmount = 0;
    //                     } else {

    //                         $sale->paid_amount += $currentDueAmount;
    //                         $sale->amount_due = 0;
    //                         $sale->update();

    //                         CustomerTransaction::create([
    //                             'customer_id' => $saleReturn->customer_id,
    //                             'sale_id' => $sale->id,
    //                             'sale_return_id' => $id,
    //                             'transaction_type' => 'return',
    //                             'amount' => $currentDueAmount,
    //                             'transaction_date' => Carbon::now()->toDateString(),
    //                             'created_by' => auth()->user()->id,
    //                             'branch_id' => auth()->user()->branch_id,
    //                         ]);

    //                         //for rifat vai start 
    //                         SaleTransaction::create(
    //                             [
    //                                 'customer_id' => $saleReturn->customer_id ?? null,
    //                                 'sale_id' => $sale->id ?? null,
    //                                 'sale_return_id' => $id,
    //                                 'cash_amount' => null,
    //                                 'due_amount' => null,
    //                                 'receive_amount' => null,
    //                                 'due_return_amount' => null,
    //                                 'remarks' =>  null,
    //                                 'created_by' => Auth::id() ?? null,
    //                                 'branch_id' => auth()->user()->branch_id,
    //                                 'cash_return_amount' => null,
    //                                 'transaction_type' => 'return_pay',
    //                                 'return_due_adjustment' => $currentDueAmount,
    //                             ]
    //                         );
    //                         //for rifat vai end

    //                         $receivedAmount -= $currentDueAmount;
    //                     }
    //                 }
    //             }

    //             if ($totalReceivedAmount > $sales_due_amount) {

    //                 CustomerTransaction::create([
    //                     'sale_return_id' => $id,
    //                     'customer_id' => $saleReturn->customer_id,
    //                     'transaction_type' => 'return',
    //                     'amount' => $totalReceivedAmount - $sales_due_amount,
    //                     'transaction_date' => Carbon::now()->toDateString(),
    //                     'created_by' => auth()->user()->id,
    //                     'branch_id' => auth()->user()->branch_id,
    //                 ]);

    //                 //for rifat vai start 
    //                 SaleTransaction::create(
    //                     [
    //                         'customer_id' => $saleReturn->customer_id ?? null,
    //                         'sale_id' => null,
    //                         'sale_return_id' => $id,
    //                         'cash_amount' => null,
    //                         'due_amount' => null,
    //                         'receive_amount' => null,
    //                         'due_return_amount' => null,
    //                         'remarks' =>  null,
    //                         'created_by' => Auth::id() ?? null,
    //                         'branch_id' => auth()->user()->branch_id,
    //                         'cash_return_amount' => null,
    //                         'transaction_type' => 'return_pay',
    //                         'return_due_adjustment' => $totalReceivedAmount - $sales_due_amount,
    //                     ]
    //                 );
    //                 //for rifat vai end
    //             }
    //         }

    //         $saleReturn->update([
    //             'verify_status' => 1,
    //             'amount_due' => $request->amount_due,
    //             'paid_amount' =>  $request->paid_amount,
    //             'payment_method_id' =>  $request->payment_method_id,
    //             'note' =>  $request->note,
    //             'verified_by' => Auth::id() ?? null,
    //             'verified_at' => now(),
    //         ]);





    //         foreach ($saleReturn->saleReturnProducts()->get() as $saleReturnProduct) {
    //             $stock_batch = new StockBatch();
    //             $stock_batch->product_id = $saleReturnProduct->product_id;
    //             $stock_batch->batch_no = $saleReturnProduct->batch_no;
    //             $stock_batch->expiry_date = $saleReturnProduct->expiry_date;
    //             $stock_batch->sale_return_id = $id;
    //             $stock_batch->sale_return_product_id = $saleReturnProduct->id;
    //             $stock_batch->received_quantity = $saleReturnProduct->quantity;
    //             $stock_batch->balanced_quantity = $saleReturnProduct->quantity;
    //             $stock_batch->branch_id = auth()->user()->branch_id;
    //             $stock_batch->save();
    //         }



    //         // Commit the transaction
    //         DB::commit();

    //         return response()->json(['success' => true, 'message' => 'Sale Return Verified successfully', 'sale_return' => $saleReturn]);
    //     } catch (\Exception $e) {
    //         // Rollback the transaction on error
    //         DB::rollBack();

    //         return response()->json(['success' => false, 'message' => 'Error Verified Sale Return', 'error' => $e->getMessage()]);
    //     }
    // }



    public function requestToSuspend($id)
    {
        DB::beginTransaction();
        try {
            $saleReturn = SaleReturn::findOrFail($id);
            if (isset($saleReturn->verify_status) && $saleReturn->verify_status != '0') {
                return response()->json(['success' => false, 'message' => 'Sale Return cannot be Request to suspend Because already Action Done']);
            }

            $saleReturn->update([
                'suspend_request' => 1,
                'suspend_request_by' => Auth::id() ?? null,
            ]);


            // Commit the transaction
            DB::commit();

            return response()->json(['success' => true, 'message' => 'Sale Return Suspend Request successfully Sent', 'sale_return' => $saleReturn]);
        } catch (\Exception $e) {
            // Rollback the transaction on error
            DB::rollBack();

            return response()->json(['success' => false, 'message' => 'Error updating sale Return Suspend Request', 'error' => $e->getMessage()]);
        }
    }

    public function suspended($id)
    {
        DB::beginTransaction();
        try {
            $saleReturn = SaleReturn::findOrFail($id);
            if (isset($saleReturn->verify_status) && $saleReturn->verify_status != '0') {
                return response()->json(['success' => false, 'message' => 'Sale Return cannot be Suspended Because already Action Done']);
            }

            $saleReturn->update([
                'verify_status' => 2,
                'suspended_by' => Auth::id() ?? null,
            ]);


            // Commit the transaction
            DB::commit();

            return response()->json(['success' => true, 'message' => 'Sale Return Suspended successfully', 'sale_return' => $saleReturn]);
        } catch (\Exception $e) {
            // Rollback the transaction on error
            DB::rollBack();

            return response()->json(['success' => false, 'message' => 'Error updating Sale Return Suspend', 'error' => $e->getMessage()]);
        }
    }
}
