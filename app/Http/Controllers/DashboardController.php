<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\DB;
use Illuminate\Http\Request;
use App\Models\Sales;
use Carbon\Carbon;
use App\Models\Purchase;
use App\Models\Supplier;
use App\Models\Product;
use App\Models\MrrTransaction;


class DashboardController extends Controller
{


    public function index()
    {
        $currentMonth = Carbon::now()->startOfMonth();
        $lastDayOfMonth = Carbon::now()->endOfMonth();

        $branch_id = auth()->user()->branch_id;
        $data['total_sale_amount'] = Sales::where('branch_id', $branch_id)->where('verify_status', 1)->whereBetween('created_at', [$currentMonth, $lastDayOfMonth])->sum('total');
        $data['total_purchase_amount'] = Purchase::where('branch_id', $branch_id)->where('verify_status', 1)->whereBetween('created_at', [$currentMonth, $lastDayOfMonth])->sum('total');
        $data['total_supplier'] = Supplier::count();
        $data['total_product'] = Product::count();
        $data['today_received_getis'] = MrrTransaction::where('branch_id', $branch_id)->whereDate('created_at', Carbon::today())->where('transaction_type', 'receive')->sum('amount');;



        $monthly_sale = Sales::where('branch_id', $branch_id)
            ->where('verify_status', 1)
            ->select(DB::raw('CAST(created_at AS DATE) as sale_date'), DB::raw('SUM(total) as total_sales'))
            ->whereBetween('created_at', [$currentMonth, $lastDayOfMonth])
            ->groupBy(DB::raw('CAST(created_at AS DATE)'))
            ->orderBy(DB::raw('CAST(created_at AS DATE)'))
            ->get();

        // Find the max and min sale values to define the range
        $max_sale = $monthly_sale->max('total_sales');
        $min_sale = $monthly_sale->min('total_sales');

        // Calculate the range for each category (equally divided into 3 parts)
        $range = ($max_sale - $min_sale) / 3;

        // Define the thresholds for the 3 categories
        $low_threshold = $min_sale + $range;  // Low range ends here
        $mid_threshold = $min_sale + (2 * $range);  // Mid range ends here

        $data['monthly_sale'] = $monthly_sale->map(function ($sale) use ($low_threshold, $mid_threshold, $max_sale) {
            // Determine the range based on the sale value
            if ($sale->total_sales <= $low_threshold) {
                $range = 'low';  // Low range sale
            } elseif ($sale->total_sales <= $mid_threshold) {
                $range = 'mid';  // Mid range sale
            } else {
                $range = 'high';  // High range sale
            }

            return [
                'x' => (string)Carbon::parse($sale->sale_date)->day,
                'y' => $sale->total_sales,
                'range' => $range  // Add the color to the result
            ];
        });

        // $data['monthly_sale'] = $monthly_sale->map(function ($sale) {
        //     return [
        //         'x' => (string)Carbon::parse($sale->sale_date)->day,
        //         'y' => $sale->total_sales
        //     ];
        // });

        return $data;
    }
}
