<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\CategoryProduct;

class CategoryProductController extends Controller
{
    public function index()
    {
        $categories = CategoryProduct::select('id', 'name')->get();

        $result = $categories->map(function ($item) {
            return [
                'id' => $item->id,
                'name_raw' => $item->name,
                'name_uppercase' => strtoupper($item->name),
                'name_capitalize' => ucwords(strtolower($item->name)),
            ];
        });

        return response()->json([
            'success' => true,
            'data' => $result
        ]);
    }
}
