<?php

namespace App\Http\Controllers\Api;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Validator;
use App\Models\SaleProduct;
use App\Models\Sales;
use App\Models\SaleDetail;
use App\Models\PurchaseProduct;
use App\Models\Product;
use App\Models\StockBatch;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use App\Models\Customer;
use App\Models\CustomerTransaction;
use App\Models\CustomerBalance;
use App\Models\SaleTransaction;


class SalesController extends Controller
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
            $saleData = $request->except('sale_products');


            if (is_string($request->sale_products)) {
                $saleProductsData = json_decode($request->sale_products, true);
            } else {
                $saleProductsData = $request->sale_products;
            }
            if ($saleData['total'] != $saleData['amount_due'] + $saleData['paid_amount']) {
                throw new \Exception("Total must be equal to the sum of Amount Due and Paid Amount");
            }

            $sale = new Sales();
            $sale->sale_code = $this->generate_sale_code();
            $sale->sale_date = $saleData['sale_date'] ?? null;
            $sale->note = $saleData['note'] ?? null;
            $sale->customer_id = $saleData['customer_id'] ?? null;
            $sale->customer_name = $saleData['customer_name'] ?? null;
            $sale->sub_total = $saleData['sub_total'] ?? null;
            $sale->total = $saleData['total'] ?? null;
            $sale->amount_due = $saleData['amount_due'] ?? null;
            $sale->paid_amount = $saleData['paid_amount'] ?? null;
            $sale->comment_on_receipt = $saleData['comment_on_receipt'] ?? null;
            $sale->item_tiers = $saleData['item_tiers'] ?? null;
            $sale->payment_method_id = $saleData['payment_method_id'] ?? null;
            $sale->branch_id = auth()->user()->branch_id ?? null;
            $sale->discount_entire_sale = $saleData['discount_entire_sale'] ?? null;
            $sale->discount_all_item_by_percent = $saleData['discount_all_item_by_percent'] ?? null;
            $sale->discount_reason = $saleData['discount_reason'] ?? null;
            $sale->created_by = auth()->user()->id ?? null;
            $sale->save();

            foreach ($saleProductsData as $product) {


                $saleProduct = new SaleProduct();
                $saleProduct->product_id = $product['product_id'] ?? null;
                $saleProduct->product_name = $product['product_name'] ?? null;
                $saleProduct->quantity = $product['quantity'] ?? null;
                $saleProduct->price = $product['price'] ?? null;
                $saleProduct->discount_percent = $product['discount_percent'] ?? null;
                $saleProduct->discount_amount = $product['discount_amount'] ?? null;
                $saleProduct->total = $product['total'] ?? null;
                $saleProduct->sale_id = $sale->id ?? null;
                $saleProduct->batch_no = $product['batch_no'] ?? null;
                $saleProduct->purchase_id = $product['purchase_id'] ?? null;
                $saleProduct->purchase_product_id = $product['purchase_product_id'] ?? null;
                $saleProduct->save();
            }
            DB::commit();
            return response()->json(['message' => 'Sale created successfully', 'sale' => $sale, 'status' => 'success'], 201);
        } catch (\Exception $e) {
            DB::rollBack();
            $data = [];
            $data['status'] = 'error';
            $data['message'] =  $e->getMessage();
            return response()->json($data, 400);
        }
    }


    private function generate_sale_code()
    {
        do {
            $sale_code = date('ymd') . rand(1000, 9999);
            $exists = Sales::where('sale_code', $sale_code)->exists();
        } while ($exists);

        return $sale_code;
    }

    /**
     * Display the specified resource.
     */
    public function show($id)
    {
        try {
            $branchId = Auth::user()->branch_id;

            $sale = Sales::with([
                'saleProducts',
                'saleProducts.products.stockBatches' => function ($query) use ($branchId) {
                    $query->where('balanced_quantity', '>', 0)->where('branch_id', $branchId);
                },
                'paymentMethod',
                // 'customer.customerBalance',

                'customer' => function ($query) use ($branchId) {
                    $query->with(['customerBalance' => function ($q) use ($branchId) {
                        $q->where('branch_id', $branchId);
                    }]);
                },
                'soldUser.roles',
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

            if ($sale->amount_due > 0 && $sale->verify_status != 1) {
                $sale['latest_due'] = [
                    'id' => $sale->id,
                    'amount_due' => $sale->amount_due,
                    'created_at' => $sale->created_at,
                ];
                $sale['total_due_amount'] = $netBalance + $sale->amount_due;
            } else if ($netBalance > 0 && isset($sale->customer_id)) {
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

            return response()->json($sale->toArray(), 200);
        } catch (\Exception $e) {
            $data = [
                'status' => 'error',
                'message' => "Failed to fetch sale details and error is: " . $e->getMessage()
            ];
            return response()->json($data, 400);
        }
    }
    public function paymentMethodWiseDue(Request $request)
    {
        try {
            $id = $request->sale_id;
            $customer_id = $request->customer_id;
            $amount_due = $request->amount_due;
            $branchId = Auth::user()->branch_id;
            $sale = Sales::where('id', $id)->first();




            $sale['previous_due_amount'] = 0;
            $sale['total_due_amount'] = 0;
            $sale['latest_due'] = null;


            $balance = CustomerBalance::where('customer_id', $customer_id)
                ->where('branch_id', $branchId)
                ->first();
            $storeBalance = $balance?->store_account_balance ?? 0;
            $receivedAmount = $balance?->received_amount ?? 0;
            $netBalance = $storeBalance - $receivedAmount;

            if ($amount_due > 0 && $sale->verify_status != 1) {
                $sale['latest_due'] = [
                    'id' => $id,
                    'amount_due' => $amount_due,
                    'created_at' => $sale->created_at,
                ];
                $sale['total_due_amount'] = $netBalance + $amount_due;
            } else if ($netBalance > 0 && isset($customer_id)) {
                $sale['latest_due'] = Sales::select('id', 'amount_due', 'created_at')->where('verify_status', 1)
                    ->where('amount_due', '>', 0)
                    ->where('customer_id', $customer_id)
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

    public function get_sale(Request $request)
    {

        try {
            $filters = $request->only(['sale_code', 'date_from', 'date_to', 'customer_id']);

            $saleQuery  = Sales::with('saleProducts.products.packSize', 'saleProducts.products.productPrices', 'paymentMethod', 'customer', 'soldUser.roles', 'branch', 'suspendRequestUser', 'verifiedUser.roles');

            if (!empty($filters['sale_code'])) {
                $saleQuery->where('sale_code', $filters['sale_code']);
            }



            if (!empty($filters['date_from']) && !empty($filters['date_to'])) {
                $dateFrom = Carbon::parse($filters['date_from']);
                $dateTo = Carbon::parse($filters['date_to']);

                if ($dateFrom->isSameDay($dateTo)) {
                    $saleQuery->whereDate('sale_date', $dateFrom->toDateString());
                } else {
                    $saleQuery->whereBetween('sale_date', [
                        $dateFrom->startOfDay(),
                        $dateTo->endOfDay(),
                    ]);
                }
            }


            if (!empty($filters['date_from']) && empty($filters['date_to'])) {
                $dateFrom = Carbon::parse($filters['date_from']);
                $dateTo = Carbon::parse($filters['date_to']);

                $saleQuery->whereDate('sale_date', $dateFrom->toDateString());
            }



            if (!empty($filters['customer_id'])) {
                $saleQuery->where('customer_id', $request->customer_id);
            }

            $sale = $saleQuery->get();

            return response()->json(['sale' => $sale], 200);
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

    public function search(Request $request)
    {


        $search = explode('-end-', $request->term)[0];
        $term = $search;

        // $term = $request->term;
        $branchId = $request->branch_id;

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
            'generic',
            // 'stockBatches',
            'stockBatches' => function ($query) use ($branchId) {
                $query->where('balanced_quantity', '>', 0)
                    ->where('branch_id', $branchId);
                // $query->whereHas('purchase', function ($purchaseQuery) use ($branchId) {
                //     $purchaseQuery->where('branch_id', $branchId);
                // });
            }
        ])
            ->where(function ($query) use ($term) {
                $query->where('products.name', 'LIKE', $term . '%');
                // ->orWhere('products.id', 'LIKE', $term . '%')
                // ->orWhereHas('category', function ($newQuery) use ($term) {
                //     $newQuery->where('name', 'LIKE', $term . '%');
                // });
                // ->orWhereHas('generic', function ($newQuery) use ($term) {
                //     $newQuery->where('name', 'LIKE', $term . '%');
                // });
            })
            // ->whereHas('stockBatches', function ($query) use ($branchId) {
            //     $query->whereHas('purchase', function ($purchaseQuery) use ($branchId) {
            //         $purchaseQuery->where('branch_id', $branchId);
            //     });
            // })
            ->whereHas('packSize')
            ->whereHas('productPrices')
            ->orderBy('products.name', 'ASC')
            // ->orderBy('products.id', 'ASC')
            ->distinct()
            ->take(10)
            ->get();

        return ['products' => $products, 'search' => $search];
    }


    public function productsWithGeneric($generic_id, $branch_id)
    {

        if (!isset($branch_id) || !isset($generic_id) || ($generic_id == 0)) {
            return [];
        }


        $branch_id = auth()->user()->branch_id;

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
                // $query->whereHas('purchase', function ($purchaseQuery) use ($branch_id) {
                //     $purchaseQuery->where('branch_id', $branch_id);
                // })
                $query->where('balanced_quantity', '>', 0)
                    ->where('branch_id', $branch_id);
            }
        ])
            ->where('products.generic_id', $generic_id)
            ->whereHas('stockBatches', function ($query) use ($branch_id) {
                $query->where('balanced_quantity', '>', 0)
                    ->where('branch_id', $branch_id);
                // ->whereHas('purchase', function ($purchaseQuery) use ($branch_id) {
                //     $purchaseQuery->where('branch_id', $branch_id);
                // })

            })
            ->orderBy('products.id', 'ASC')
            ->distinct()
            ->get();

        return $products;
    }

    public function verifySalesList(Request $request)
    {

        $search = $request->input('search', '');
        $perPage = $request->input('paginate', 10);

        $query = Sales::with([
            'customer',
            'suspendRequestUser',
            'saleProducts.products' => function ($query) {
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
            'soldUser'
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

    public function allSalesPaginated(Request $request)
    {
        $search = $request->input('search', '');

        $query = Sales::with('saleProducts', 'paymentMethod', 'soldUser', 'customer', 'branch')
            ->where('branch_id', auth()->user()->branch_id)
            ->where('verify_status', '!=', 2);

        if ($search) {
            // $query->where('sale_code', 'LIKE', '%' . $search . '%')
            //     ->orWhere('note', 'LIKE', '%' . $search . '%');

            $query->whereHas('customer', function ($CustomerQuery) use ($search) {
                $CustomerQuery->where('first_name', 'LIKE', '%' . $search . '%');
            })->orWhereHas('soldUser', function ($soldQuery) use ($search) {
                $soldQuery->where('name', 'LIKE', '%' . $search . '%');
            })->orWhere('sale_code', 'LIKE', '%' . $search . '%')
                ->orWhere('total', 'LIKE', '%' . $search . '%')
                ->orWhere('note', 'LIKE', '%' . $search . '%');
        }
        $perPage = $request->input('paginate', 10);
        $sales = $query->latest('id')->paginate($perPage);

        $response = $sales->toArray();
        $response['search'] = $search;

        return response()->json($response);
    }
    public function verified($id, Request $request)
    {
        DB::beginTransaction();
        try {
            $sale = Sales::findOrFail($id);
            if (isset($sale->verify_status) && $sale->verify_status != '0') {
                return response()->json(['status' => 'error', 'success' => false, 'message' => 'Sale cannot be Verified Because already Action Done']);
            }

            if ($sale->total != $request->amount_due + $request->paid_amount) {
                return response()->json(['status' => 'error', 'success' => false, 'message' => 'Total must be equal to the sum of Amount Due and Paid Amount']);
            }

            if (isset($request->customer_id) && ($request->amount_due > 0)) {

                // $customer = Customer::findOrFail($sale->customer_id);
                // $customer->update([
                //     'store_account_balance' => ($customer->store_account_balance + $sale->amount_due),
                // ]);


                $balance = CustomerBalance::where('customer_id', $request->customer_id)
                    ->where('branch_id', auth()->user()->branch_id) // Ensure to check the correct branch
                    ->first();

                if ($balance) {
                    $balance->store_account_balance += $request->amount_due;
                    $balance->save();
                } else {
                    // Handle case when balance does not exist (Optional, depending on your logic)
                    $balance = CustomerBalance::create([
                        'customer_id' => $request->customer_id,
                        'branch_id' => auth()->user()->branch_id,
                        'store_account_balance' => +$request->amount_due,
                        'received_amount' => 0,
                    ]);
                }

                CustomerTransaction::create([
                    'customer_id' => $request->customer_id,
                    'sale_id' => $id,
                    'transaction_type' => 'due',
                    'amount' => $request->amount_due,
                    'transaction_date' => Carbon::now()->toDateString(),
                    'created_by' => auth()->user()->id,
                    'branch_id' => auth()->user()->branch_id,
                ]);
            }

            $sale->update([
                'verify_status' => 1,
                'amount_due' => $request->amount_due,
                'paid_amount' =>  $request->paid_amount,
                'payment_method_id' =>  $request->payment_method_id,
                'customer_id' =>  $request->customer_id,
                'note' =>  $request->note,
                'verified_by' => Auth::id() ?? null,
                'verified_at' => now(),
            ]);


            //for rifat vai start 
            SaleTransaction::create(
                [
                    'customer_id' => $request->customer_id ?? null,
                    'sale_id' => $id,
                    'sale_return_id' => null,
                    'cash_amount' => $request->paid_amount ?? null,
                    'due_amount' => $request->amount_due ?? null,
                    'receive_amount' => null,
                    'due_return_amount' => null,
                    'remarks' => $request->note ?? null,
                    'created_by' => Auth::id() ?? null,
                    'branch_id' => auth()->user()->branch_id,
                    'cash_return_amount' => null,
                    'transaction_type' => 'sale',
                ]
            );
            //for rifat vai end







            foreach ($sale->saleProducts()->get() as $product) {
                $product['sale_id'] = $sale->id;

                $stockBatches = StockBatch::where('product_id', $product['product_id'])
                    ->where('balanced_quantity', '>', 0)
                    ->where('branch_id', $sale->branch_id)
                    // ->whereHas('purchase', function ($query) use ($sale) {
                    //     $query->where('branch_id', $sale->branch_id);
                    // })
                    ->orderBy('expiry_date')
                    ->get();
                if ($stockBatches->count() == 0 || ($stockBatches->sum('balanced_quantity') < $product['quantity'])) {
                    return ['status' => 'error', 'message' => 'Stock Out!', 'product' => $product];
                }

                $remainingQuantity = $product['quantity'];

                foreach ($stockBatches as $stockBatch) {
                    if ($remainingQuantity <= 0) {
                        break;
                    }

                    $currentBalance = $stockBatch->balanced_quantity;

                    $product['batch_no'] = $stockBatch->batch_no;
                    $product['purchase_id'] = $stockBatch->purchase_id;
                    $product['purchase_product_id'] = $stockBatch->purchase_product_id;
                    if ($currentBalance >= $remainingQuantity) {

                        $product['quantity'] = $remainingQuantity;

                        // $saleProduct = new SaleDetail();
                        // $saleProduct->product_id = $product['product_id'] ?? null;
                        // $saleProduct->product_name = $product['product_name'] ?? null;
                        // $saleProduct->quantity = $product['quantity'] ?? null;
                        // $saleProduct->price = $product['price'] ?? null;
                        // $saleProduct->discount_percent = $product['discount_percent'] ?? null;
                        // $saleProduct->total = $product['total'] ?? null;
                        // $saleProduct->sale_id = $product['sale_id'] ?? null;
                        // $saleProduct->batch_no = $product['batch_no'] ?? null;
                        // $saleProduct->purchase_id = $product['purchase_id'] ?? null;
                        // $saleProduct->purchase_product_id = $product['purchase_product_id'] ?? null;
                        // $saleProduct->save();

                        $saleProduct = new SaleDetail();
                        $saleProduct->product_id = (int) $product['product_id'] ?? null;
                        $saleProduct->product_name = $product['product_name'] ?? null; // should be a string
                        $saleProduct->quantity = (float) $product['quantity'] ?? null;
                        $saleProduct->price = (float) $product['price'] ?? null;
                        $saleProduct->discount_percent = (float) $product['discount_percent'] ?? null;
                        $saleProduct->discount_amount = (float) $product['discount_amount'] ?? null;
                        $saleProduct->total = (float) $product['total'] ?? null;
                        $saleProduct->sale_id = (int) $product['sale_id'] ?? null;
                        $saleProduct->batch_no = (int) $product['batch_no'] ?? null;
                        $saleProduct->purchase_id = (int) $product['purchase_id'] ?? null;
                        $saleProduct->purchase_product_id = (int) $product['purchase_product_id'] ?? null;
                        $saleProduct->sale_product_id = (int) $product['id'] ?? null;
                        $saleProduct->save();

                        // Decrease the balanced_quantity by the remaining quantity
                        $stockBatch->balanced_quantity -= $remainingQuantity;
                        $stockBatch->update();

                        $remainingQuantity = 0;
                    } else {

                        $product['quantity'] = $stockBatch->balanced_quantity;

                        // $saleProduct = new SaleDetail();
                        // $saleProduct->product_id = $product['product_id'] ?? null;
                        // $saleProduct->product_name = $product['product_name'] ?? null;
                        // $saleProduct->quantity = $product['quantity'] ?? null;
                        // $saleProduct->price = $product['price'] ?? null;
                        // $saleProduct->discount_percent = $product['discount_percent'] ?? null;
                        // $saleProduct->total = $product['total'] ?? null;
                        // $saleProduct->sale_id = $product['sale_id'] ?? null;
                        // $saleProduct->batch_no = $product['batch_no'] ?? null;
                        // $saleProduct->purchase_id = $product['purchase_id'] ?? null;
                        // $saleProduct->purchase_product_id = $product['purchase_product_id'] ?? null;
                        // $saleProduct->save();

                        $saleProduct = new SaleDetail();
                        $saleProduct->product_id = (int) $product['product_id'] ?? null;
                        $saleProduct->product_name = $product['product_name'] ?? null; // should be a string
                        $saleProduct->quantity = (float) $product['quantity'] ?? null;
                        $saleProduct->price = (float) $product['price'] ?? null;
                        $saleProduct->discount_percent = (float) $product['discount_percent'] ?? null;
                        $saleProduct->total = (float) $product['total'] ?? null;
                        $saleProduct->sale_id = (int) $product['sale_id'] ?? null;
                        $saleProduct->batch_no = (int) $product['batch_no'] ?? null;
                        $saleProduct->purchase_id = (int) $product['purchase_id'] ?? null;
                        $saleProduct->purchase_product_id = (int) $product['purchase_product_id'] ?? null;
                        $saleProduct->sale_product_id = (int) $product['id'] ?? null;
                        $saleProduct->save();

                        // Decrease the balanced_quantity to zero
                        $stockBatch->balanced_quantity = 0;
                        $stockBatch->update();

                        $remainingQuantity -= $currentBalance;
                    }
                }
            }



            // Commit the transaction
            DB::commit();

            return response()->json(['status' => 'success', 'success' => true, 'message' => 'Sale Verified successfully', 'sale' => $sale]);
        } catch (\Exception $e) {
            // Rollback the transaction on error
            DB::rollBack();

            return response()->json(['status' => 'error', 'success' => false, 'message' => 'Error Verified Sale', 'error' => $e->getMessage()]);
        }
    }
    public function requestToSuspend($id)
    {
        DB::beginTransaction();
        try {
            $sale = Sales::findOrFail($id);
            if (isset($sale->verify_status) && $sale->verify_status != '0') {
                return response()->json(['success' => false, 'message' => 'Sale cannot be Request to suspend Because already Action Done']);
            }

            $sale->update([
                'suspend_request' => 1,
                'suspend_request_by' => Auth::id() ?? null,
            ]);


            // Commit the transaction
            DB::commit();

            return response()->json(['success' => true, 'message' => 'Sale Suspend Request successfully Sent', 'sale' => $sale]);
        } catch (\Exception $e) {
            // Rollback the transaction on error
            DB::rollBack();

            return response()->json(['success' => false, 'message' => 'Error updating sale Suspend Request', 'error' => $e->getMessage()]);
        }
    }

    public function suspended($id)
    {
        DB::beginTransaction();
        try {
            $sale = Sales::findOrFail($id);
            if (isset($sale->verify_status) && $sale->verify_status != '0') {
                return response()->json(['success' => false, 'message' => 'Sale cannot be Suspended Because already Action Done']);
            }

            $sale->update([
                'verify_status' => 2,
                'suspended_by' => Auth::id() ?? null,
            ]);


            // Commit the transaction
            DB::commit();

            return response()->json(['success' => true, 'message' => 'Sale Suspended successfully', 'sale' => $sale]);
        } catch (\Exception $e) {
            // Rollback the transaction on error
            DB::rollBack();

            return response()->json(['success' => false, 'message' => 'Error updating Sale', 'error' => $e->getMessage()]);
        }
    }
}
