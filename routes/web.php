<?php

use App\Models\Category;
use App\Models\Generic;
use Illuminate\Support\Facades\Route;
use App\Models\Supplier;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use App\Models\Reconciliation;
use App\Models\StockBatch;
use App\Models\Sales;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Carbon;
use App\Models\CashBalance;
use App\Models\SaleReturn;
use App\Models\CustomerTransaction;
use App\Models\MrrTransaction;
use App\Models\Purchase;
use App\Models\SupplierTransaction;
use App\Models\Expense;

use Illuminate\Support\Facades\Artisan;





/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "web" middleware group. Make something great!
|
*/

Route::get('/run-storage-link', function () {
    // Check if the link already exists
    $link = public_path('storage');

    if (!file_exists($link)) {
        // Run the Artisan command to create the symbolic link
        Artisan::call('storage:link');
        
        return 'Storage link created successfully via Artisan';
    }

    return 'Storage link already exists';
});




Route::get('/run-socialite-link', function () {

    Artisan::call('composer require laravel/socialite');

    return 'socialite link created successfully via Artisan';

});

Route::get('/_ops/prime', function () {
	Artisan::call('cache:clear');
    Artisan::call('route:clear');
    Artisan::call('config:clear');

    return response()->json([
        'message' => 'success',
    ]);
});


// Route::get('/run-storage-link', function () {
//     $target = storage_path('app/public');
//     $link   = public_path('storage');

//     if (!file_exists($link)) {
//         symlink($target, $link);
//         return 'Storage link created successfully';
//     }

//     return 'Storage link already exists';
// });


Route::get('/supplier_transaction', function () {
    // $supplier_transactions = DB::table('supplier_transactions')->update(
    //     [
    //         'branch_id' => 6,
    //     ]
    // );

    // dd($supplier_transactions);
});


Route::get('/supplier_update_balance', function () {
    // $suppliers = DB::table('suppliers')->get();

    // foreach ($suppliers as $supplier) {


    //     DB::table('supplier_balances')->updateOrInsert(
    //         [
    //             'supplier_id' => $supplier->id,
    //             'branch_id' => 6,
    //         ],

    //         [
    //             'store_account_balance' => $supplier->store_account_balance ?? 0,
    //             'pay_amount' => $supplier->pay_amount ?? 0,
    //         ]
    //     );
    // }

    // dd($suppliers);
});

Route::get('/mrr_transaction', function () {
    // $mrr_transactions = DB::table('mrr_transactions')->update(
    //     [
    //         'branch_id' => 6,
    //     ]
    // );

    // dd($mrr_transactions);
});


Route::get('/mrr_update_balance', function () {
    // $mrrs = DB::table('mrrs')->get();

    // foreach ($mrrs as $mrr) {


    //     DB::table('mrr_balances')->updateOrInsert(
    //         [
    //             'mrr_id' => $mrr->id,
    //             'branch_id' => 6,
    //         ],

    //         [
    //             'store_account_balance' => $mrr->store_account_balance ?? 0,
    //             'received_amount' => $mrr->received_amount ?? 0,
    //         ]
    //     );
    // }

    // dd($mrrs);
});

Route::get('/customer_transaction', function () {
    // $customer_transactions = DB::table('customer_transactions')->update(
    //     [
    //         'branch_id' => 6,
    //     ]
    // );

    // dd($customer_transactions);
});


Route::get('/customer_update_balance', function () {
    // $customers = DB::table('customers')->get();

    // foreach ($customers as $customer) {


    //     DB::table('customer_balances')->updateOrInsert(
    //         [
    //             'customer_id' => $customer->id,
    //             'branch_id' => 6,
    //         ],

    //         [
    //             'store_account_balance' => $customer->store_account_balance ?? 0,
    //             'received_amount' => $customer->received_amount ?? 0,
    //         ]
    //     );
    // }

    // dd($customers);
});

Route::get('/password_change', function () {
    // User::where('id', 20)->update(['password' => Hash::make('web@apps')]);
    // return 'Password Changed';
});

Route::get('/re-assign-all-permissions-super-admin', function () {

    // $user = User::where('id', 1)->first();
    // $user->assignRole('Super Admin');
    // $superAdminRole = Role::findByName('Super Admin');
    // $superAdminRole->syncPermissions(Permission::all());
    // return $superAdminRole;
    // dd($data);
});


Route::get('/', function () {


    // try {
    //     $branch_id = 9;
    //     $lastBalance = CashBalance::where('branch_id', $branch_id)->latest('id')->first();

    //     $fromDate = $lastBalance ? Carbon::parse($lastBalance->created_at) : Carbon::now();
    //     $toDate = Carbon::now();


    //     $data['cash_opening_amount'] = isset($lastBalance) && $lastBalance->type == 1 ? $lastBalance->cash_opening_amount : 0;



    //     $cash_sales = Sales::where('branch_id', $branch_id)
    //         ->when($fromDate->equalTo($toDate), function ($query) use ($fromDate) {
    //             $query->where('verified_at', $fromDate);
    //         }, function ($query) use ($fromDate, $toDate) {
    //             $query->whereBetween('verified_at', [$fromDate, $toDate]);
    //         })
    //         ->where('verify_status', 1)
    //         // ->whereHas('paymentMethod', function ($query) {
    //         //     $query->where('name', 'Cash in Hand');
    //         // })
    //         ->get();


    //     $data['cash_sales'] =  $cash_sales->sum('paid_amount');

    //     // for rifat vai show start
    //     $data['sales_cash_amount'] =   $data['cash_sales'];
    //     $data['sales_total_amount'] =  $cash_sales->sum('total');
    //     $data['sales_amount_due'] =  $cash_sales->sum('amount_due');
    //     // for rifat vai show end

    //     $data['cash_sales_return'] = SaleReturn::where('branch_id', $branch_id)
    //         ->when($fromDate->equalTo($toDate), function ($query) use ($fromDate) {
    //             $query->where('verified_at', $fromDate);
    //         }, function ($query) use ($fromDate, $toDate) {
    //             $query->whereBetween('verified_at', [$fromDate, $toDate]);
    //         })
    //         ->where('verify_status', 1)
    //         // ->whereHas('paymentMethod', function ($query) {
    //         //     $query->where('name', 'Cash in Hand');
    //         // })
    //         ->sum('paid_amount');



    //     $customerTransactions = CustomerTransaction::where('branch_id', $branch_id)
    //         ->where('transaction_type', 'receive')
    //         ->when($fromDate->equalTo($toDate), function ($query) use ($fromDate) {
    //             $query->where('created_at', $fromDate);
    //         }, function ($query) use ($fromDate, $toDate) {
    //             $query->whereBetween('created_at', [$fromDate, $toDate]);
    //         })
    //         ->get();

    //     $totalSaleTransactionAmount = $customerTransactions->sum('amount');

    //     // for rifat vai show
    //     $data['total_customer_due_received'] = $totalSaleTransactionAmount;
    //     // for rifat vai show end

    //     if ($customerTransactions->pluck('sale_id')->isNotEmpty()) {
    //         $saleIds = $customerTransactions->pluck('sale_id');

    //         $todaySaleIds = Sales::where('branch_id', $branch_id)
    //             ->whereIn('id', $saleIds)
    //             ->when($fromDate->equalTo($toDate), function ($query) use ($fromDate) {
    //                 $query->where('verified_at', $fromDate);
    //             }, function ($query) use ($fromDate, $toDate) {
    //                 $query->whereBetween('verified_at', [$fromDate, $toDate]);
    //             })
    //             ->pluck('id');

    //         $effectedSaleAmount = $customerTransactions
    //             ->whereIn('sale_id', $todaySaleIds)
    //             ->sum('amount');

    //         $totalSaleTransactionAmount -= $effectedSaleAmount;

    //         // for rifat vai show start
    //         $data['sales_cash_amount'] -= $effectedSaleAmount;
    //         $data['sales_amount_due'] += $effectedSaleAmount;
    //         // for rifat vai show end
    //     }


    //     $data['cash_sales'] += $totalSaleTransactionAmount;








    //     $data['getis_received'] = MrrTransaction::where('branch_id', $branch_id)
    //         ->where('transaction_type', 'receive')
    //         ->when($fromDate->equalTo($toDate), function ($query) use ($fromDate) {
    //             $query->where('created_at', $fromDate);
    //         }, function ($query) use ($fromDate, $toDate) {
    //             $query->whereBetween('created_at', [$fromDate, $toDate]);
    //         })
    //         ->sum('amount');

    //     $data['cash_purchased'] = Purchase::where('branch_id', $branch_id)
    //         ->when($fromDate->equalTo($toDate), function ($query) use ($fromDate) {
    //             $query->where('verified_at', $fromDate);
    //         }, function ($query) use ($fromDate, $toDate) {
    //             $query->whereBetween('verified_at', [$fromDate, $toDate]);
    //         })
    //         ->where('verify_status', 1)
    //         // ->whereHas('paymentMethod', function ($query) {
    //         //     $query->where('name', 'Cash in Hand');
    //         // })
    //         ->sum('paid_amount');


    //     $supplierTransactions = SupplierTransaction::where('branch_id', $branch_id)
    //         ->where('transaction_type', 'pay')
    //         ->when($fromDate->equalTo($toDate), function ($query) use ($fromDate) {
    //             $query->where('created_at', $fromDate);
    //         }, function ($query) use ($fromDate, $toDate) {
    //             $query->whereBetween('created_at', [$fromDate, $toDate]);
    //         })
    //         ->get();

    //     $totalTransactionAmount = $supplierTransactions->sum('amount');

    //     if ($supplierTransactions->pluck('purchase_id')->isNotEmpty()) {
    //         $purchaseIds = $supplierTransactions->pluck('purchase_id');

    //         $todayPurchaseIds = Purchase::where('branch_id', $branch_id)
    //             ->whereIn('id', $purchaseIds)
    //             ->when($fromDate->equalTo($toDate), function ($query) use ($fromDate) {
    //                 $query->where('verified_at', $fromDate);
    //             }, function ($query) use ($fromDate, $toDate) {
    //                 $query->whereBetween('verified_at', [$fromDate, $toDate]);
    //             })
    //             ->pluck('id');

    //         $effectedAmount = $supplierTransactions
    //             ->whereIn('purchase_id', $todayPurchaseIds)
    //             ->sum('amount');

    //         $totalTransactionAmount -= $effectedAmount;
    //     }


    //     $data['cash_purchased'] += $totalTransactionAmount;

    //     $data['cash_total_additions'] = 0;
    //     $data['cash_total_subtraction_and_expense'] =  Expense::where('branch_id', $branch_id)
    //         ->when($fromDate->equalTo($toDate), function ($query) use ($fromDate) {
    //             $query->where('created_at', $fromDate);
    //         }, function ($query) use ($fromDate, $toDate) {
    //             $query->whereBetween('created_at', [$fromDate, $toDate]);
    //         })
    //         ->sum(DB::raw('amount'));
    //     dd($data);
    //     return response()->json(['data' => $data], 201);
    // } catch (Exception $e) {
    //     dd($e->getMessage());
    //     return $this->responseWithError($e->getMessage());
    // }
    return view('welcome');
});

Route::get('/terminal', function () {

    Artisan::call('queue:work');

    return 'successfully';
});

Route::get('/sales_total_check', function () {
    // $discount_entire_sale = Sales::where('verify_status', 1)->sum('discount_entire_sale');
    // $total = Sales::where('verify_status', 1)->sum('total');

    // $sale = Sales::join('sale_products', 'sales.id', '=', 'sale_products.sale_id')
    //     ->where('sales.verify_status', 1)
    //     ->selectRaw('SUM((quantity * price) - discount_amount) as subtotal')
    //     ->get()[0];
    // dd($discount_entire_sale, $total, $sale);
});



Route::get('/sales_total_update', function () {

    // $sales = Sales::get();
    // // Sales::chunkById(100, function ($sales) {
    // foreach ($sales as $sale) {
    //     // DB::transaction(function () use ($sale) {
    //     $subtotal = DB::table('sale_products')
    //         ->where('sale_id', $sale->id)
    //         ->selectRaw('SUM((quantity * price) - discount_amount) as subtotal')
    //         ->value('subtotal');

    //     $sale->update(['sub_total' => $subtotal]);

    //     // $total = $subtotal - (float)$sale->discount_entire_sale;
    //     // dump($total, $subtotal, (float)$sale->discount_entire_sale, ';;;;;;;;;;;;;;;;;;;;;;;;;;;');

    //     // $sale->update(['total' => $total]);
    //     // });
    // }
    // // });
    // return 'true';
});

Route::get('/fuad_fahim', function () {

    dd('fuad_fahim');
});


Route::get('/reconcilation_verified', function () {


    // DB::beginTransaction();
    // try {

    //     $branchId = 1;
    //     $reconciliations = Reconciliation::where('branch_id', $branchId)->where('verify_status', 0)->take(80)->get();
    //     // $reconciliation = Reconciliation::findOrFail($id);

    //     foreach ($reconciliations as $reconciliation) {

    //         $id = $reconciliation->id;

    //         if (isset($reconciliation->verify_status) && $reconciliation->verify_status != '0') {
    //             return response()->json(['success' => false, 'message' => 'Reconciliation cannot be Verified Because already Action Done']);
    //         }



    //         $reconciliation->update([
    //             'verify_status' => 1,
    //             'verified_by' => 31 ?? null,
    //         ]);

    //         // $branchId = auth()->user()->branch_id;


    //         foreach ($reconciliation->reconciliationProducts()->get() as $reconciliationProduct) {



    //             $reconciliationProduct->stock = StockBatch::where('branch_id', $branchId)->where('product_id', $reconciliationProduct->product_id)->sum('balanced_quantity');

    //             if ((float)$reconciliationProduct->stock == (float)$reconciliationProduct->quantity) {
    //                 continue;
    //             }

    //             // if (isset($reconciliationProduct->purchase_ids)) {
    //             // $purchase_ids = explode(",", $reconciliationProduct->purchase_ids);

    //             if ((float)$reconciliationProduct->stock > (float)$reconciliationProduct->quantity) {
    //                 $stockBatches = StockBatch::where('product_id', $reconciliationProduct->product_id)
    //                     // ->whereIn('purchase_id', $purchase_ids)
    //                     ->where('balanced_quantity', '>', 0)
    //                     ->where('branch_id',  $reconciliation->branch_id)
    //                     // ->whereHas('purchase', function ($query) use ($reconciliation) {
    //                     //     $query->where('branch_id', $reconciliation->branch_id);
    //                     // })
    //                     ->orderBy('expiry_date')
    //                     ->get();


    //                 if ($stockBatches->count() == 0) {
    //                     return ['status' => 'error', 'message' => 'Stock Out!'];
    //                 }

    //                 $remainingQuantity = (float)$reconciliationProduct->stock - (float)$reconciliationProduct->quantity;

    //                 foreach ($stockBatches as $stockBatch) {
    //                     if ($remainingQuantity <= 0) {
    //                         break;
    //                     }

    //                     $currentBalance = $stockBatch->balanced_quantity;

    //                     $reconciliationProduct->batch_no = $stockBatch->batch_no;
    //                     $reconciliationProduct->expiry_date = $stockBatch->expiry_date;
    //                     $reconciliationProduct->update();

    //                     if ($currentBalance >= $remainingQuantity) {



    //                         $stockBatch->reconciliation_quantity -= $remainingQuantity;
    //                         $stockBatch->balanced_quantity -= $remainingQuantity;
    //                         $stockBatch->reconciliation_id = $id;
    //                         $stockBatch->reconciliation_product_id = $reconciliationProduct->id;
    //                         $stockBatch->update();

    //                         $remainingQuantity = 0;
    //                     } else {


    //                         $stockBatch->reconciliation_quantity -= $stockBatch->balanced_quantity;
    //                         $stockBatch->reconciliation_id = $id;
    //                         $stockBatch->reconciliation_product_id = $reconciliationProduct->id;
    //                         $stockBatch->balanced_quantity = 0;
    //                         $stockBatch->update();

    //                         $remainingQuantity -= $currentBalance;
    //                     }
    //                 }
    //             }

    //             if ((float)$reconciliationProduct->stock < (float)$reconciliationProduct->quantity) {

    //                 // $purchase_id = $purchase_ids[0];

    //                 $stockBatch = StockBatch::where('product_id', $reconciliationProduct->product_id)
    //                     ->where('branch_id',  $reconciliation->branch_id)
    //                     // ->where('purchase_id', $purchase_id)
    //                     // ->whereHas('purchase', function ($query) use ($reconciliation) {
    //                     //     $query->where('branch_id', $reconciliation->branch_id);
    //                     // })
    //                     ->orderBy('expiry_date')
    //                     ->first();


    //                 if (!$stockBatch) {
    //                     $stock_batch = new StockBatch();
    //                     $stock_batch->product_id = $reconciliationProduct->product_id;
    //                     $stock_batch->batch_no = 'Reconciliation';

    //                     $stock_batch->reconciliation_id = $id;
    //                     $stock_batch->reconciliation_product_id = $reconciliationProduct->id;
    //                     // $stock_batch->received_quantity = $reconciliationProduct->quantity;
    //                     $stock_batch->balanced_quantity = $reconciliationProduct->quantity;
    //                     $stock_batch->reconciliation_quantity = $reconciliationProduct->quantity;
    //                     $stock_batch->branch_id = $branchId;
    //                     $stock_batch->save();
    //                 } else {
    //                     $remainingQuantity = (float)$reconciliationProduct->quantity - (float)$reconciliationProduct->stock;

    //                     $reconciliationProduct->batch_no = $stockBatch->batch_no;
    //                     $reconciliationProduct->expiry_date = $stockBatch->expiry_date;
    //                     $reconciliationProduct->update();

    //                     $stockBatch->reconciliation_quantity += $remainingQuantity;
    //                     $stockBatch->balanced_quantity += $remainingQuantity;
    //                     $stockBatch->reconciliation_id = $id;
    //                     $stockBatch->reconciliation_product_id = $reconciliationProduct->id;
    //                     $stockBatch->update();
    //                 }
    //             }
    //             // } else {


    //             // }
    //         }
    //     }
    //     DB::commit();

    //     return response()->json(['success' => true, 'message' => 'Reconciliation Verified successfully', 'reconciliation' => $reconciliation]);
    // } catch (\Exception $e) {
    //     DB::rollBack();

    //     return response()->json(['success' => false, 'message' => 'Error updating reconciliation', 'error' => $e->getMessage()]);
    // }
    dd('not done');
});
Route::get('/reconciliation_verified_sum', function () {
    // DB::beginTransaction();
    // try {
    //     $branch_id = 8;
    //     $reconciliation_products = DB::table('reconciliation_products')
    //         ->whereNull('expiry_date')
    //         ->whereDate('created_at', '>', '2025-09-22')->get();
    //     // dd($reconciliation_products->count());
    //     foreach ($reconciliation_products as $reconciliation_product) {

    //         DB::table('stock_batches')->insert(
    //             [
    //                 "product_id" => $reconciliation_product->product_id,
    //                 "batch_no" => "Reconciliation",
    //                 "expiry_date" => null,
    //                 "purchase_id" => null,
    //                 "purchase_product_id" => null,
    //                 "purchase_bonus_product_id" => null,
    //                 "received_quantity" => $reconciliation_product->quantity,
    //                 "balanced_quantity" => $reconciliation_product->quantity,
    //                 "locked" => null,
    //                 "created_at" => date('Y-m-d H:i:s'),
    //                 "updated_at" => date('Y-m-d H:i:s'),
    //                 "sale_return_id" => null,
    //                 "sale_return_product_id" => null,
    //                 "cost" => null,
    //                 "reconciliation_id" => $reconciliation_product->reconciliation_id,
    //                 "reconciliation_product_id" => $reconciliation_product->id,
    //                 "reconciliation_quantity" => $reconciliation_product->quantity,
    //                 "branch_id" => 8,
    //                 "purchase_return_id" => null,
    //                 "purchase_return_detail_id" => null,
    //             ]
    //         );

    //         DB::table('reconciliation_products')->where('id', $reconciliation_product->id)->update([
    //             'expiry_date' => date('Y-m-d H:i:s')
    //         ]);
    //     }

    //     DB::commit();

    //     return response()->json(['success' => true, 'message' => 'Reconciliation Verified successfully']);
    // } catch (\Exception $e) {
    //     DB::rollBack();

    //     return response()->json(['success' => false, 'message' => 'Error updating reconciliation', 'error' => $e->getMessage()]);
    // }
});
