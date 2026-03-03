<?php

namespace App\Http\Controllers;

use App\Models\Branch;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\DB;
use App\Models\CustomerFile;
use Illuminate\Http\Request;
use App\Models\CustomerTax;
use App\Models\Customer;
use App\Models\CustomerBalance;
use App\Models\CustomerBalanceUpdateHistory;
use App\Models\Sales;
use App\Models\SaleReturn;
use Exception;
use Carbon\Carbon;
use App\Models\CustomerTransaction;
use App\Models\SaleTransaction;


class CustomerController extends Controller
{
    public function allCustomersPaginated(Request $request)
    {

        $search = $request->input('search', '');
        $perPage = $request->input('paginate', 10);
        $branchId = auth()->user()->branch_id;

        $query = Customer::with('mrrInfo')
            ->join('customer_balances', function ($join) use ($branchId) {
                $join->on('customers.id', '=', 'customer_balances.customer_id')
                    ->where('customer_balances.branch_id', '=', $branchId);
            })
            ->selectRaw('customers.*, customer_balances.store_account_balance, customer_balances.received_amount, COALESCE(customer_balances.store_account_balance, 0) - COALESCE(customer_balances.received_amount, 0) as balance')
            ->orderBy('customers.id', 'desc');

        if ($search) {
            $query->where('customers.first_name', 'LIKE', '%' . $search . '%')
                ->orWhere('customers.last_name', 'LIKE', '%' . $search . '%')
                ->orWhere('customers.contact', 'LIKE', '%' . $search . '%')
                ->orWhere('customers.company_name', 'LIKE', '%' . $search . '%');
        }

        $customers = $query->paginate($perPage);



        $response = $customers->toArray();
        $response['search'] = $search;

        return response()->json($response);
    }

    public function search(Request $request)
    {
        $term = $request->term;
        $branchId = auth()->user()->branch_id;

        $customers = Customer::where(function ($query) use ($term) {
            $query->where('company_name', 'LIKE', '%' . $term . '%')
                ->orWhere('first_name', 'LIKE', '%' . $term . '%')
                ->orWhere('last_name', 'LIKE', '%' . $term . '%')
                ->orWhere('contact', 'LIKE', '%' . $term . '%');
        })
            ->whereHas('customerBalance', function ($q) use ($branchId) {
                $q->where('branch_id', $branchId);
            })
            ->take(10)
            ->get();

        // $customers = Customer::where('company_name', 'LIKE', '%' . $term . '%')
        //     ->orWhere('first_name', 'LIKE', '%' . $term . '%')
        //     ->orWhere('last_name', 'LIKE', '%' . $term . '%')
        //     ->orWhere('contact', 'LIKE', '%' . $term . '%')

        //     ->take(10)

        //     ->get();

        return $customers;
    }

    public function store(Request $request)
    {
        // Validate the request data
        // $request->validate([
        //     'first_name' => 'required|string|max:255',
        //     'last_name' => 'required|string|max:255',
        //     'email' => 'required|email|max:255',
        //     'taxes' => 'required|json',
        //     'files.*' => 'file|mimes:png,jpg,jpeg|max:2048',
        // ]);
        // Begin a transaction to ensure data consistency
        DB::beginTransaction();

        try {
            // Insert the customer data into the customers table
            $customer = Customer::create([
                'first_name' => $request->input('first_name'),
                'last_name' => $request->input('last_name'),
                'address_1' => $request->input('address_1'),
                'contact' => $request->input('contact'),
                'email' => $request->input('email'),
                'address_2' => $request->input('address_2'),
                'city' => $request->input('city'),
                'state_or_province' => $request->input('state_or_province'),
                'zip' => $request->input('zip'),
                'country' => $request->input('country'),
                'comments' => $request->input('comments'),
                'internal_notes' => $request->input('internal_notes'),
                // 'store_account_balance' => $request->input('store_account_balance'),
                'credit_limit' => $request->input('credit_limit'),
                'company_name' => $request->input('company_name'),
                'account_no' => $request->input('account_no'),
                'override_default_tax_for_sale' => $request->input('override_default_tax_for_sale'),
                'tax_group' => $request->input('tax_group'),
                'cumulative' => $request->input('cumulative'),
                'taxable' => $request->input('taxable'),
                'non_tax_certificate_number' => $request->input('non_tax_certificate_number'),
                'tier_type' => $request->input('tier_type'),
                'mrr' => $request->input('mrr'),
                'mrr_id' => $request->input('mrr_id'),
            ]);

            CustomerBalance::updateOrCreate(
                [
                    'customer_id' => $customer->id,
                    'branch_id' => auth()->user()->branch_id,
                ],
                [
                    'store_account_balance' => $request->input('store_account_balance', 0),
                    'received_amount' => 0,
                ]
            );

            CustomerBalanceUpdateHistory::create([
                'customer_id' => $customer->id,
                'store_account_balance' => $request->input('store_account_balance', 0),
                'received_amount' => 0,
                'branch_id' => auth()->user()->branch_id,
                'created_by' => auth()->user()->id,
            ]);

            // Handle the main image upload
            if ($request->hasFile('image_path')) {
                $imagePath = $request->file('image_path')->store('customer_images', 'public');
                $customer->image_path = $imagePath;
                $customer->save();
            }

            // Insert the taxes data into the customer_taxes table
            $taxes = json_decode($request->input('taxes'), true);
            if ($taxes) {
                foreach ($taxes as $tax) {
                    CustomerTax::create([
                        'customer_id' => $customer->id,
                        'name' => $tax['name'],
                        'percent' => $tax['percent'],
                    ]);
                }
            }

            // Handle file uploads and insert the file information into the customer_files table
            if ($request->hasFile('files')) {
                foreach ($request->file('files') as $file) {
                    $path = $file->store('customer_files', 'public');

                    CustomerFile::create([
                        'customer_id' => $customer->id,
                        'path' => $path,
                        'original_name' => $file->getClientOriginalName(),
                        'mime_type' => $file->getClientMimeType(),
                        'size' => $file->getSize(),
                    ]);
                }
            }

            // Commit the transaction
            DB::commit();

            return response()->json(['message' => 'Customer data stored successfully.', 'customer' => $customer], 201);
        } catch (\Exception $e) {
            // Rollback the transaction on error
            DB::rollBack();

            return response()->json(['message' => 'Error storing customer data: ' . $e->getMessage()], 500);
        }
    }

    public function show($id)
    {

        try {
            $branchId = auth()->user()->branch_id;

            $customer = Customer::with('files', 'mrrInfo')
                ->leftJoin('customer_balances', function ($join) use ($branchId) {
                    $join->on('customers.id', '=', 'customer_balances.customer_id')
                        ->where('customer_balances.branch_id', '=', $branchId);
                })
                ->selectRaw('customers.*, customer_balances.store_account_balance,customer_balances.received_amount, COALESCE(customer_balances.store_account_balance, 0) - COALESCE(customer_balances.received_amount, 0) as balance')
                ->where('customers.id', $id)->first();

            return response()->json($customer, 200);
        } catch (\Exception $e) {
            $data = [
                'status' => 'error',
                'message' => "Failed to fetch Customer details and error is: " . $e->getMessage()
            ];
            return response()->json($data, 400);
        }
    }

    // public function customerTransaction($id)
    // {

    //     try {
    //         $branchId = auth()->user()->branch_id;
    //         $data['customer'] = Customer::leftJoin('customer_balances', function ($join) use ($branchId) {
    //             $join->on('customers.id', '=', 'customer_balances.customer_id')
    //                 ->where('customer_balances.branch_id', '=', $branchId);
    //         })->selectRaw('customers.*, customer_balances.store_account_balance, customer_balances.received_amount, COALESCE(customer_balances.store_account_balance, 0) - COALESCE(customer_balances.received_amount, 0) as balance')
    //             ->where('customers.id', $id)
    //             ->first();

    //         $data['sales'] = Sales::select('*', 'amount_due as balance')->where('verify_status', 1)
    //             ->where('amount_due', '>', 0)
    //             ->where('customer_id', $id)
    //             ->where('branch_id', $branchId)
    //             ->get();


    //         $data['previous_balance'] = $data['customer']->balance - $data['sales']->sum('balance');
    //         return response()->json($data, 200);
    //     } catch (\Exception $e) {
    //         $data = [
    //             'status' => 'error',
    //             'message' => "Failed to fetch Customer details and error is: " . $e->getMessage()
    //         ];
    //         return response()->json($data, 400);
    //     }
    // }
    public function customerTransaction($id)
    {

        try {
            $branchId = auth()->user()->branch_id;



            $data['customer'] = Customer::leftJoin('customer_balances', function ($join) use ($branchId) {
                $join->on('customers.id', '=', 'customer_balances.customer_id')
                    ->where('customer_balances.branch_id', '=', $branchId);
            })->selectRaw('customers.*, customer_balances.store_account_balance, customer_balances.received_amount, COALESCE(customer_balances.store_account_balance, 0) - COALESCE(customer_balances.received_amount, 0) as balance')
                ->where('customers.id', $id)
                ->first();




            $data['sales'] = Sales::select('*', 'amount_due as balance')
                ->where('verify_status', 1)
                ->where('amount_due', '>', 0)
                ->where('customer_id', $id)
                ->where('branch_id', $branchId)
                ->get();

            $data['sales_total_balance'] = $data['sales']->sum('balance');

            $data['sale_returns'] = SaleReturn::select('*', 'amount_due as balance')
                ->where('verify_status', 1)
                ->where('amount_due', '>', 0)
                ->where('customer_id', $id)
                ->where('branch_id', $branchId)
                ->get();
            $data['sale_returns_total_balance'] = $data['sale_returns']->sum('balance');



            $data['previous_balance'] = $data['customer']->balance - ($data['sales']->sum('balance') - $data['sale_returns']->sum('balance'));
            $data['previous_balance'] = round($data['previous_balance'], 2);

            return response()->json($data, 200);
        } catch (\Exception $e) {
            $data = [
                'status' => 'error',
                'message' => $e->getMessage()
            ];
            return response()->json($data, 400);
        }
    }
    public function customerLastDayTransaction($id)
    {

        try {
            $branchId = auth()->user()->branch_id;

            $data['branch'] = Branch::find($branchId);

            $lastTransaction = CustomerTransaction::whereIn('transaction_type', ['pay', 'receive'])->where('customer_id', $id)->where('branch_id', $branchId)->latest('id')->first();
            $last_Transaction = [];
            if ($lastTransaction) {
                $last_Transaction = CustomerTransaction::with('sale', 'saleReturn')->whereIn('transaction_type', ['pay', 'receive'])->where('customer_id', $id)->where('branch_id', $branchId)->whereDate('created_at',  date('Y-m-d', strtotime($lastTransaction->created_at)))->get();
            }
            $transaction_by_type = collect($last_Transaction)->groupBy('transaction_type');

            $data['last_transaction']['transaction_date'] = isset($lastTransaction) ? date('Y-m-d', strtotime($lastTransaction->created_at)) : null;
            $data['last_transaction']['sale'] = isset($transaction_by_type['receive']) ? $transaction_by_type['receive'] : [];
            $data['last_transaction']['sale_return'] = isset($transaction_by_type['pay']) ? $transaction_by_type['pay'] : [];
            $data['last_transaction']['sale_total'] = isset($transaction_by_type['receive']) ? $transaction_by_type['receive']->sum('amount') : 0;
            $data['last_transaction']['sale_return_total'] = isset($transaction_by_type['pay']) ? $transaction_by_type['pay']->sum('amount') : 0;



            $data['customer'] = Customer::leftJoin('customer_balances', function ($join) use ($branchId) {
                $join->on('customers.id', '=', 'customer_balances.customer_id')
                    ->where('customer_balances.branch_id', '=', $branchId);
            })->selectRaw('customers.*, customer_balances.store_account_balance, customer_balances.received_amount, COALESCE(customer_balances.store_account_balance, 0) - COALESCE(customer_balances.received_amount, 0) as remaining_balance')
                ->where('customers.id', $id)
                ->first();



            $data['sales_total_remaining_balance'] = Sales::select('*', 'amount_due as balance')
                ->where('verify_status', 1)
                ->where('amount_due', '>', 0)
                ->where('customer_id', $id)
                ->where('branch_id', $branchId)
                ->sum('amount_due');


            $data['sale_returns_total_remaining_balance'] = SaleReturn::select('*', 'amount_due as balance')
                ->where('verify_status', 1)
                ->where('amount_due', '>', 0)
                ->where('customer_id', $id)
                ->where('branch_id', $branchId)
                ->sum('amount_due');


            $previous_balance = $data['customer']->remaining_balance - ($data['sales_total_remaining_balance'] - $data['sale_returns_total_remaining_balance']);

            $data['total_remaining_balance'] = $data['customer']->remaining_balance;
            $data['sales_total_remaining_balance'] += $previous_balance > 0 ? abs($previous_balance) : 0;
            $data['sale_returns_total_remaining_balance'] += $previous_balance < 0 ? abs($previous_balance) : 0;


            return response()->json($data, 200);
        } catch (\Exception $e) {
            $data = [
                'status' => 'error',
                'message' => $e->getMessage()
            ];
            return response()->json($data, 400);
        }
    }

    public function update(Request $request, $id)
    {
        DB::beginTransaction();
        try {

            $customer = Customer::findOrFail($id);





            $customer->update($request->only([
                'first_name',
                'last_name',
                'address_1',
                'contact',
                'email',
                'address_2',
                'city',
                'state_or_province',
                'zip',
                'country',
                'comments',
                'internal_notes',
                'credit_limit',
                'company_name',
                'account_no',
                'override_default_tax_for_sale',
                'tax_group',
                'cumulative',
                'taxable',
                'non_tax_certificate_number',
                'tier_type',
                'mrr',
                'mrr_id',
            ]));

            //dd($customer);

            if ($request->has('store_account_balance')) {

                $customerBalancesInfo = CustomerBalance::where('customer_id', $customer->id)
                    ->where('branch_id', auth()->user()->branch_id)
                    ->first();


                if ($customerBalancesInfo) {

                    CustomerBalanceUpdateHistory::create([
                        'customer_id' => $customer->id,
                        'store_account_balance' => $customerBalancesInfo->store_account_balance,
                        'received_amount' => $customerBalancesInfo->received_amount,
                        'branch_id' => auth()->user()->branch_id,
                        'created_by' => auth()->user()->id,
                    ]);
                }

                CustomerBalanceUpdateHistory::create([
                    'customer_id' => $customer->id,
                    'store_account_balance' => $request->input('store_account_balance') ?? 0,
                    'received_amount' => $request->input('received_amount') ?? 0,
                    'branch_id' => auth()->user()->branch_id,
                    'created_by' => auth()->user()->id,
                ]);



                CustomerBalance::updateOrCreate(
                    [
                        'customer_id' => $customer->id,
                        'branch_id' => auth()->user()->branch_id,
                    ],
                    [
                        'store_account_balance' => $request->input('store_account_balance'),
                    ]
                );
            }

            // Handle the main image upload
            if ($request->hasFile('image_path')) {
                if (isset($customer->image_path) && Storage::disk('public')->exists($customer->image_path)) {
                    Storage::disk('public')->delete($customer->image_path);
                }
                $imagePath = $request->file('image_path')->store('customer_images', 'public');
                $customer->image_path = $imagePath;
                $customer->update();
            }

            // Handle multiple file uploads
            if ($request->hasFile('files')) {
                $existingSupplierFiles = $customer->files()->get();
                foreach ($existingSupplierFiles as $existingImage) {
                    if (isset($existingImage->path) && Storage::disk('public')->exists($existingImage->path)) {
                        Storage::disk('public')->delete($existingImage->path);
                    }
                    $existingImage->delete();
                }
                foreach ($request->file('files') as $file) {
                    $filePath = $file->store('customer_files', 'public');

                    CustomerFile::create([
                        'customer_id' => $customer->id,
                        'path' => $filePath,
                        'original_name' => $file->getClientOriginalName(),
                        'mime_type' => $file->getClientMimeType(),
                        'size' => $file->getSize(),
                    ]);
                }
            }
            DB::commit();
            return response()->json(['message' => 'Customer and files Update successfully'], 201);
        } catch (Exception $e) {
            DB::rollback();
            return $this->responseWithError($e->getMessage());
        }
    }

    public function received(Request $request, $id)
    {
        DB::beginTransaction();
        try {

            // Decoding request data
            $previousBalance = is_string($request->previous_balance) ? json_decode($request->previous_balance, true) : $request->previous_balance;
            $saleTransactionData = is_string($request->sale_transaction) ? json_decode($request->sale_transaction, true) : $request->sale_transaction;
            $saleReturnsTransactionData = is_string($request->sale_return_transaction) ? json_decode($request->sale_return_transaction, true) : $request->sale_return_transaction;

            // Validating balances
            if (isset($previousBalance)) {
                if (abs($previousBalance['pay_balance']) > abs($previousBalance['balance'])) {
                    return response()->json(['status' => 'error', 'message' => 'Adjustment/Mismatch Pay balance cannot be greater than the balance', 'previous_balance' => $previousBalance], 422);
                }

                if ($previousBalance["balance"] > 0) {
                    $total_pre_and_sale_balance = collect($saleTransactionData)->sum('pay_balance') + abs($previousBalance['pay_balance']);
                    if (round((float) $total_pre_and_sale_balance, 2) != round((float) $request->sale_pay_amount, 2)) {
                        return response()->json(['status' => 'error', 'message' => 'Sale Pay balance mismatch to detail data'], 422);
                    }
                }

                if ($previousBalance["balance"] < 0) {
                    $total_pre_and_sale_return_balance = collect($saleReturnsTransactionData)->sum('pay_balance') + abs($previousBalance['pay_balance']);
                    if (round((float) $total_pre_and_sale_return_balance, 2) != round((float) $request->sale_return_pay_amount, 2)) {
                        return response()->json(['status' => 'error', 'message' => 'Sale Return Pay balance mismatch to detail data'], 422);
                    }
                }
            } else {
                if (round((float) collect($saleTransactionData)->sum('pay_balance'), 2) != round((float) $request->sale_pay_amount, 2)) {
                    return response()->json(['status' => 'error', 'message' => 'Sale Pay balance mismatch to detail data'], 422);
                }

                if (round((float) collect($saleReturnsTransactionData)->sum('pay_balance'), 2) != round((float) $request->sale_return_pay_amount, 2)) {
                    return response()->json(['status' => 'error', 'message' => 'Sale Return Pay balance mismatch to detail data'], 422);
                }
            }




            $balance = CustomerBalance::where('customer_id', $id)
                ->where('branch_id', auth()->user()->branch_id)
                ->first();

            if (!$balance) {
                $balance = CustomerBalance::updateOrCreate(
                    [
                        'customer_id' => $id,
                        'branch_id' => auth()->user()->branch_id,
                    ],
                    [
                        'store_account_balance' => 0,
                        'received_amount' => 0,
                    ]
                );
            }

            $balance->received_amount += ($request->sale_pay_amount - $request->sale_return_pay_amount);
            $balance->save();


            // Processing Sale Transactions
            foreach ($saleTransactionData as $saleTransaction) {
                if ($saleTransaction['pay_balance'] > $saleTransaction['balance']) {
                    return response()->json(['status' => 'error', 'message' => 'Pay balance cannot be greater than the balance', 'sale_transaction' => $saleTransaction], 422);
                }

                $sale = Sales::find($saleTransaction['id']);
                $sale->amount_due -= $saleTransaction['pay_balance'];
                $sale->paid_amount += $saleTransaction['pay_balance'];
                $sale->update();

                CustomerTransaction::create([
                    'customer_id' => $id,
                    'sale_id' => $saleTransaction['id'],
                    'transaction_type' => 'receive',
                    'amount' => $saleTransaction['pay_balance'],
                    'transaction_date' => Carbon::now()->toDateString(),
                    'created_by' => auth()->user()->id,
                    'branch_id' => auth()->user()->branch_id,
                ]);

                //for rifat vai start 
                SaleTransaction::create(
                    [
                        'customer_id' => $id ?? null,
                        'sale_id' => $saleTransaction['id'],
                        // 'sale_return_id' => $saleReturnTransaction['id'],
                        'cash_amount' =>  null,
                        'due_amount' =>  null,
                        'receive_amount' => $saleTransaction['pay_balance'],
                        'due_return_amount' => null,
                        'remarks' => null,
                        'created_by' => auth()->user()->id ?? null,
                        'branch_id' => auth()->user()->branch_id,
                        'cash_return_amount' => null,
                        'transaction_type' =>  'receive',
                    ]
                );
                //for rifat vai end
            }

            // Processing Purchase Return Transactions
            foreach ($saleReturnsTransactionData as $saleReturnTransaction) {
                if ($saleReturnTransaction['pay_balance'] > $saleReturnTransaction['balance']) {
                    return response()->json(['status' => 'error', 'message' => 'Pay balance cannot be greater than the balance', 'sale_return_transaction' => $saleReturnTransaction], 422);
                }

                $saleReturn = SaleReturn::find($saleReturnTransaction['id']);
                $saleReturn->amount_due -= $saleReturnTransaction['pay_balance'];
                $saleReturn->paid_amount += $saleReturnTransaction['pay_balance'];
                $saleReturn->update();

                CustomerTransaction::create([
                    'customer_id' => $id,
                    'sale_return_id' => $saleReturnTransaction['id'],
                    'transaction_type' => 'pay',
                    'amount' => $saleReturnTransaction['pay_balance'],
                    'transaction_date' => Carbon::now()->toDateString(),
                    'created_by' => auth()->user()->id,
                    'branch_id' => auth()->user()->branch_id,
                ]);
                //for rifat vai start 
                SaleTransaction::create(
                    [
                        'customer_id' => $id ?? null,
                        // 'sale_id' => $sale->id ?? null,
                        'sale_return_id' => $saleReturnTransaction['id'],
                        'cash_amount' =>  null,
                        'due_amount' =>  null,
                        'receive_amount' => $saleReturnTransaction['pay_balance'],
                        'due_return_amount' => null,
                        'remarks' => null,
                        'created_by' => auth()->user()->id ?? null,
                        'branch_id' => auth()->user()->branch_id,
                        'cash_return_amount' => null,
                        'transaction_type' =>  'pay',
                    ]
                );
                //for rifat vai end
            }

            // Handling Previous Balance Transaction
            if (isset($previousBalance)) {

                CustomerTransaction::create([
                    'customer_id' => $id,
                    'transaction_type' =>  $previousBalance['balance'] > 0 ? 'receive' : 'pay',
                    'amount' => abs($previousBalance['pay_balance']),
                    'transaction_date' => Carbon::now()->toDateString(),
                    'created_by' => auth()->user()->id,
                    'branch_id' => auth()->user()->branch_id,
                ]);

                //for rifat vai start 
                SaleTransaction::create(
                    [
                        'customer_id' => $id ?? null,
                        // 'sale_id' => $sale->id ?? null,
                        'sale_return_id' => null,
                        'cash_amount' =>  null,
                        'due_amount' =>  null,
                        'receive_amount' => abs($previousBalance['pay_balance']),
                        'due_return_amount' => null,
                        'remarks' => null,
                        'created_by' => auth()->user()->id ?? null,
                        'branch_id' => auth()->user()->branch_id,
                        'cash_return_amount' => null,
                        'transaction_type' => $previousBalance['balance'] > 0 ? 'receive' : 'pay',
                    ]
                );
                //for rifat vai end
            }




            // if (is_string($request->sale_due_data)) {
            //     $saleDueData = json_decode($request->sale_due_data, true);
            // } else {
            //     $saleDueData = $request->sale_due_data;
            // }

            // $idWiseSaleDueData = collect($saleDueData)->groupBy('id');

            // $sales = Sales::where('verify_status', 1)
            //     ->where('amount_due', '>', 0)
            //     ->whereIn('id', collect($saleDueData)->pluck('id'))
            //     ->where('branch_id', auth()->user()->branch_id)
            //     ->get();

            // $sales_due_amount = collect($saleDueData)->sum('pay_balance');


            // if (collect($saleDueData)->sum('pay_balance') < $request->received_amount) {

            //     $excludedIds = collect($saleDueData)->pluck('id');

            //     $additionalSales = Sales::where('verify_status', 1)
            //         ->where('amount_due', '>', 0)
            //         ->where('customer_id', $id)
            //         ->where('branch_id', auth()->user()->branch_id)
            //         ->when($excludedIds->isNotEmpty(), function ($query) use ($excludedIds) {
            //             return $query->whereNotIn('id', $excludedIds);
            //         })
            //         ->get();


            //     $sales = $sales->merge($additionalSales)->unique('id');

            //     $sales_due_amount += $additionalSales->sum('amount_due');
            // }






            // $receivedAmount = $request->received_amount;
            // $totalReceivedAmount = $receivedAmount;

            // if ($sales->count() > 0) {

            //     foreach ($sales as $sale) {
            //         if ($receivedAmount <= 0) {
            //             break;
            //         }

            //         $currentDueAmount = isset($idWiseSaleDueData[$sale->id][0]['pay_balance']) ?
            //             $idWiseSaleDueData[$sale->id][0]['pay_balance'] : $sale->amount_due;

            //         if ($currentDueAmount >= $receivedAmount) {


            //             $sale->amount_due -= $receivedAmount;
            //             $sale->paid_amount += $receivedAmount;
            //             $sale->update();

            //             CustomerTransaction::create([
            //                 'customer_id' => $id,
            //                 'sale_id' => $sale->id,
            //                 'transaction_type' => 'receive',
            //                 'amount' => $receivedAmount,
            //                 'transaction_date' => Carbon::now()->toDateString(),
            //                 'created_by' => auth()->user()->id,
            //                 'branch_id' => auth()->user()->branch_id,
            //             ]);

            //             //for rifat vai start 
            //             SaleTransaction::create(
            //                 [
            //                     'customer_id' => $id ?? null,
            //                     'sale_id' => $sale->id ?? null,
            //                     'sale_return_id' => null,
            //                     'cash_amount' =>  null,
            //                     'due_amount' =>  null,
            //                     'receive_amount' => $receivedAmount,
            //                     'due_return_amount' => null,
            //                     'remarks' => null,
            //                     'created_by' => auth()->user()->id ?? null,
            //                     'branch_id' => auth()->user()->branch_id,
            //                     'cash_return_amount' => null,
            //                     'transaction_type' => 'receive',
            //                 ]
            //             );
            //             //for rifat vai end

            //             $receivedAmount = 0;
            //         } else {

            //             $sale->paid_amount += $currentDueAmount;
            //             $sale->amount_due = 0;
            //             $sale->update();

            //             CustomerTransaction::create([
            //                 'customer_id' => $id,
            //                 'sale_id' => $sale->id,
            //                 'transaction_type' => 'receive',
            //                 'amount' => $currentDueAmount,
            //                 'transaction_date' => Carbon::now()->toDateString(),
            //                 'created_by' => auth()->user()->id,
            //                 'branch_id' => auth()->user()->branch_id,
            //             ]);


            //             //for rifat vai start 
            //             SaleTransaction::create(
            //                 [
            //                     'customer_id' => $id ?? null,
            //                     'sale_id' => $sale->id ?? null,
            //                     'sale_return_id' => null,
            //                     'cash_amount' =>  null,
            //                     'due_amount' =>  null,
            //                     'receive_amount' => $currentDueAmount,
            //                     'due_return_amount' => null,
            //                     'remarks' => null,
            //                     'created_by' => auth()->user()->id ?? null,
            //                     'branch_id' => auth()->user()->branch_id,
            //                     'cash_return_amount' => null,
            //                     'transaction_type' => 'receive',
            //                 ]
            //             );
            //             //for rifat vai end

            //             $receivedAmount -= $currentDueAmount;
            //         }
            //     }
            // }

            // if ($totalReceivedAmount > $sales_due_amount) {

            //     CustomerTransaction::create([
            //         'customer_id' => $id,
            //         'transaction_type' => 'receive',
            //         'amount' => $totalReceivedAmount - $sales_due_amount,
            //         'transaction_date' => Carbon::now()->toDateString(),
            //         'created_by' => auth()->user()->id,
            //         'branch_id' => auth()->user()->branch_id,
            //     ]);

            //     //for rifat vai start 
            //     SaleTransaction::create(
            //         [
            //             'customer_id' => $id ?? null,
            //             'sale_id' => null,
            //             'sale_return_id' => null,
            //             'cash_amount' =>  null,
            //             'due_amount' =>  null,
            //             'receive_amount' => $totalReceivedAmount - $sales_due_amount,
            //             'due_return_amount' => null,
            //             'remarks' => null,
            //             'created_by' => auth()->user()->id ?? null,
            //             'branch_id' => auth()->user()->branch_id,
            //             'cash_return_amount' => null,
            //             'transaction_type' => 'receive',
            //         ]
            //     );
            //     //for rifat vai end
            // }
            // else {

            //     CustomerTransaction::create([
            //         'customer_id' => $id,
            //         'transaction_type' => 'receive',
            //         'amount' => $request->received_amount,
            //         'transaction_date' => Carbon::now()->toDateString(),
            //         'created_by' => auth()->user()->id,
            //     ]);
            // }



            DB::commit();
            return response()->json(['status' => 'success', 'message' => 'Customer Amount Received Successfully', 'customer_id' => $id], 201);
        } catch (Exception $e) {
            DB::rollback();
            return response()->json(['status' => 'error', 'message' => $e->getMessage()], 422);
            return $this->responseWithError($e->getMessage());
        }
    }
    // public function received(Request $request, $id)
    // {
    //     DB::beginTransaction();
    //     try {

    //         // $customer = Customer::findOrFail($id);
    //         // $customer->received_amount = ($customer->received_amount + $request->received_amount);
    //         // $customer->update();




    //         $balance = CustomerBalance::where('customer_id', $id)
    //             ->where('branch_id', auth()->user()->branch_id)
    //             ->first();

    //         if (!$balance) {
    //             $balance = CustomerBalance::updateOrCreate(
    //                 [
    //                     'customer_id' => $id,
    //                     'branch_id' => auth()->user()->branch_id,
    //                 ],
    //                 [
    //                     'store_account_balance' => 0,
    //                     'received_amount' => 0,
    //                 ]
    //             );
    //         }

    //         $balance->received_amount += $request->received_amount;
    //         $balance->save();


    //         if (is_string($request->sale_due_data)) {
    //             $saleDueData = json_decode($request->sale_due_data, true);
    //         } else {
    //             $saleDueData = $request->sale_due_data;
    //         }

    //         $idWiseSaleDueData = collect($saleDueData)->groupBy('id');

    //         $sales = Sales::where('verify_status', 1)
    //             ->where('amount_due', '>', 0)
    //             ->whereIn('id', collect($saleDueData)->pluck('id'))
    //             ->where('branch_id', auth()->user()->branch_id)
    //             ->get();

    //         $sales_due_amount = collect($saleDueData)->sum('pay_balance');


    //         if (collect($saleDueData)->sum('pay_balance') < $request->received_amount) {

    //             $excludedIds = collect($saleDueData)->pluck('id');

    //             $additionalSales = Sales::where('verify_status', 1)
    //                 ->where('amount_due', '>', 0)
    //                 ->where('customer_id', $id)
    //                 ->where('branch_id', auth()->user()->branch_id)
    //                 ->when($excludedIds->isNotEmpty(), function ($query) use ($excludedIds) {
    //                     return $query->whereNotIn('id', $excludedIds);
    //                 })
    //                 ->get();


    //             $sales = $sales->merge($additionalSales)->unique('id');

    //             $sales_due_amount += $additionalSales->sum('amount_due');
    //         }






    //         $receivedAmount = $request->received_amount;
    //         $totalReceivedAmount = $receivedAmount;

    //         if ($sales->count() > 0) {

    //             foreach ($sales as $sale) {
    //                 if ($receivedAmount <= 0) {
    //                     break;
    //                 }

    //                 $currentDueAmount = isset($idWiseSaleDueData[$sale->id][0]['pay_balance']) ?
    //                     $idWiseSaleDueData[$sale->id][0]['pay_balance'] : $sale->amount_due;

    //                 if ($currentDueAmount >= $receivedAmount) {


    //                     $sale->amount_due -= $receivedAmount;
    //                     $sale->paid_amount += $receivedAmount;
    //                     $sale->update();

    //                     CustomerTransaction::create([
    //                         'customer_id' => $id,
    //                         'sale_id' => $sale->id,
    //                         'transaction_type' => 'receive',
    //                         'amount' => $receivedAmount,
    //                         'transaction_date' => Carbon::now()->toDateString(),
    //                         'created_by' => auth()->user()->id,
    //                         'branch_id' => auth()->user()->branch_id,
    //                     ]);

    //                     //for rifat vai start 
    //                     SaleTransaction::create(
    //                         [
    //                             'customer_id' => $id ?? null,
    //                             'sale_id' => $sale->id ?? null,
    //                             'sale_return_id' => null,
    //                             'cash_amount' =>  null,
    //                             'due_amount' =>  null,
    //                             'receive_amount' => $receivedAmount,
    //                             'due_return_amount' => null,
    //                             'remarks' => null,
    //                             'created_by' => auth()->user()->id ?? null,
    //                             'branch_id' => auth()->user()->branch_id,
    //                             'cash_return_amount' => null,
    //                             'transaction_type' => 'receive',
    //                         ]
    //                     );
    //                     //for rifat vai end

    //                     $receivedAmount = 0;
    //                 } else {

    //                     $sale->paid_amount += $currentDueAmount;
    //                     $sale->amount_due = 0;
    //                     $sale->update();

    //                     CustomerTransaction::create([
    //                         'customer_id' => $id,
    //                         'sale_id' => $sale->id,
    //                         'transaction_type' => 'receive',
    //                         'amount' => $currentDueAmount,
    //                         'transaction_date' => Carbon::now()->toDateString(),
    //                         'created_by' => auth()->user()->id,
    //                         'branch_id' => auth()->user()->branch_id,
    //                     ]);


    //                     //for rifat vai start 
    //                     SaleTransaction::create(
    //                         [
    //                             'customer_id' => $id ?? null,
    //                             'sale_id' => $sale->id ?? null,
    //                             'sale_return_id' => null,
    //                             'cash_amount' =>  null,
    //                             'due_amount' =>  null,
    //                             'receive_amount' => $currentDueAmount,
    //                             'due_return_amount' => null,
    //                             'remarks' => null,
    //                             'created_by' => auth()->user()->id ?? null,
    //                             'branch_id' => auth()->user()->branch_id,
    //                             'cash_return_amount' => null,
    //                             'transaction_type' => 'receive',
    //                         ]
    //                     );
    //                     //for rifat vai end

    //                     $receivedAmount -= $currentDueAmount;
    //                 }
    //             }
    //         }

    //         if ($totalReceivedAmount > $sales_due_amount) {

    //             CustomerTransaction::create([
    //                 'customer_id' => $id,
    //                 'transaction_type' => 'receive',
    //                 'amount' => $totalReceivedAmount - $sales_due_amount,
    //                 'transaction_date' => Carbon::now()->toDateString(),
    //                 'created_by' => auth()->user()->id,
    //                 'branch_id' => auth()->user()->branch_id,
    //             ]);

    //             //for rifat vai start 
    //             SaleTransaction::create(
    //                 [
    //                     'customer_id' => $id ?? null,
    //                     'sale_id' => null,
    //                     'sale_return_id' => null,
    //                     'cash_amount' =>  null,
    //                     'due_amount' =>  null,
    //                     'receive_amount' => $totalReceivedAmount - $sales_due_amount,
    //                     'due_return_amount' => null,
    //                     'remarks' => null,
    //                     'created_by' => auth()->user()->id ?? null,
    //                     'branch_id' => auth()->user()->branch_id,
    //                     'cash_return_amount' => null,
    //                     'transaction_type' => 'receive',
    //                 ]
    //             );
    //             //for rifat vai end
    //         }
    //         // else {

    //         //     CustomerTransaction::create([
    //         //         'customer_id' => $id,
    //         //         'transaction_type' => 'receive',
    //         //         'amount' => $request->received_amount,
    //         //         'transaction_date' => Carbon::now()->toDateString(),
    //         //         'created_by' => auth()->user()->id,
    //         //     ]);
    //         // }



    //         DB::commit();
    //         return response()->json(['message' => 'Customer Amount Received Successfully'], 201);
    //     } catch (Exception $e) {
    //         DB::rollback();
    //         return $this->responseWithError($e->getMessage());
    //     }
    // }



    public function customer_all()
    {
        $customer = Customer::all();
        return response()->json($customer);
    }


    public function destroy($id)
    {
        $customer = Customer::findOrFail($id);

        if (isset($customer->image_path) && Storage::disk('public')->exists($customer->image_path)) {
            Storage::disk('public')->delete($customer->image_path);
        }

        $existingSupplierFiles = $customer->files()->get();
        foreach ($existingSupplierFiles as $existingImage) {
            if (isset($existingImage->path) && Storage::disk('public')->exists($existingImage->path)) {
                Storage::disk('public')->delete($existingImage->path);
            }
            $existingImage->delete();
        }

        CustomerBalance::where('customer_id', $id)->delete();
        CustomerTax::where('customer_id', $id)->delete();
        CustomerBalanceUpdateHistory::where('customer_id', $id)->delete();


        $customer->delete();

        return response()->json('Customer deleted successfully', 200);
    }
}
