<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Generic;
use App\Models\EcomPackName;
use Illuminate\Validation\ValidationException;
use Exception;
use DB;


class EcomPackNameController extends Controller
{

    public function search(Request $request)
    {
        $term = $request->term;

        $strengths = EcomPackName::where('name', 'LIKE', '%' . $term . '%')
            ->take(10)
            ->get();

        return $strengths;
    }
}
