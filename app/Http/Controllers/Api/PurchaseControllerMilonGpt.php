<?php

namespace App\Http\Controllers\Api;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Validator;
use App\Models\Product;

class PurchaseController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        try {
            $perPage = 10; // Number of items per page, you can adjust as needed
            $purchases = DB::table('purchases')->paginate($perPage);

            if ($purchases->isEmpty()) {
                throw new \Exception("No purchases found");
            }

            // Fetch details for each purchase
            foreach ($purchases as $purchase) {
                $details = DB::table('purchase_details')->where('purchase_id', $purchase->id)->get();
                $purchase->details = $details;
            }

            return response()->json($purchases, 200);
        } catch (\Exception $e) {
            $data = [
                'status' => 'error',
                'message' => "Failed to fetch purchases and error is: " . $e->getMessage()
            ];
            return response()->json($data, 400);
        }
    }

    public function store(Request $request)
    {

        $validated = Validator::make($request->all(), [
            'supplier_id' => 'required',
            'purchase_date' => 'required',
            'note' => 'required',
        ]);

        if ($validated->fails()) {
            return response([
                'message' => $validated->errors(),
                'status' => 'error'
            ], 200);
        }
        DB::beginTransaction();
        try {
            $purchaseGetId = DB::table('purchases')->insertGetId([
                'supplier_id' => $request->supplier_id ?? null,
                'purchase_date' => $request->purchase_date ?? null,
                'note' => $request->note ?? null,
                'subtotal' => $request->subAmount ?? null,
                'vattotal' => $request->vat ?? null,
                'totalamount' => $request->totalAmount ?? null,
                'discount' => $request->discount ?? null,
                'paidamount' => $request->paidAmount ?? null,
                'dueamount' => $request->dueAmount ?? null,
                'created_at' => date("Y-m-d H:i:s")
            ]);

            if (isset($request->PurchaseDetails)) {
                $PurchaseDetails = $request->PurchaseDetails;
                foreach ($PurchaseDetails as $info) {
                    DB::table('purchase_details')->insertGetId([
                        'purchase_id' => $purchaseGetId ?? null,
                        'product_id' => $info['product_id'] ?? null,
                        'quantity' => $info['quantity'] ?? null,
                        'price' => $info['price'],
                        'created_at' => date("Y-m-d H:i:s")
                    ]);
                }
            }

            $data['status'] = 'success';
            $data['message'] = "Data Stored Successfully";

            DB::commit();
            return response()->json($data, 200);
        } catch (\Exception $e) {
            DB::rollBack();
            $data = [];
            $data['status'] = 'error';
            $data['message'] = "Failed to store data and error is.." . $e->getMessage();
            return response()->json($data, 400);
        }
    }

    public function show($id)
    {

        try {
            $purchase = DB::table('purchases')->where('id', $id)->first();

            if (!$purchase) {
                throw new \Exception("Purchase not found");
            }

            $details = DB::table('purchase_details')->where('purchase_id', $id)->get();
            $purchase->details = $details;

            return response()->json($purchase, 200);
        } catch (\Exception $e) {
            $data = [
                'status' => 'error',
                'message' => "Failed to fetch purchase details and error is: " . $e->getMessage()
            ];
            return response()->json($data, 400);
        }
    }


    public function update(Request $request, $id)
    {
        $validated = Validator::make($request->all(), [
            'supplier_id' => 'required',
            'purchase_date' => 'required',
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
            $purchase = DB::table('purchases')->where('id', $id)->first();

            if (!$purchase) {
                throw new \Exception("Purchase not found");
            }

            DB::table('purchases')
                ->where('id', $id)
                ->update([
                    'supplier_id' => $request->supplier_id ?? null,
                    'purchase_date' => $request->purchase_date ?? null,
                    'note' => $request->note ?? null,
                    'subtotal' => $request->subtotal ?? null,
                    'vattotal' => $request->vattotal ?? null,
                    'totalamount' => $request->totalamount ?? null,
                    'discount' => $request->discount ?? null,
                    'paidamount' => $request->paidamount ?? null,
                    'dueamount' => $request->dueamount ?? null,
                    'updated_at' => now()
                ]);

            DB::table('purchase_details')->where('purchase_id', $id)->delete();

            if (isset($request->PurchaseDetails)) {
                $purchaseDetails = json_decode($request->PurchaseDetails);
                foreach ($purchaseDetails as $info) {
                    DB::table('purchase_details')->insert([
                        'purchase_id' => $id,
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
    public function destroy($id)
    {
        DB::beginTransaction();

        try {
            // Check if purchase exists
            $purchase = DB::table('purchases')->where('id', $id)->first();

            if (!$purchase) {
                throw new \Exception("Purchase not found");
            }

            // Delete purchase details first
            DB::table('purchase_details')->where('purchase_id', $id)->delete();

            // Delete the purchase
            DB::table('purchases')->where('id', $id)->delete();

            $data['status'] = 'success';
            $data['message'] = "Purchase Deleted Successfully";

            DB::commit();
            return response()->json($data, 200);
        } catch (\Exception $e) {
            DB::rollBack();
            $data = [];
            $data['status'] = 'error';
            $data['message'] = "Failed to delete purchase and error is.." . $e->getMessage();
            return response()->json($data, 400);
        }
    }
}
