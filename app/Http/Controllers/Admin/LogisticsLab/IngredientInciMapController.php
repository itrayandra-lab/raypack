<?php

namespace App\Http\Controllers\Admin\LogisticsLab;

use App\Http\Controllers\Controller;
use App\Models\IngredientInciMap;
use Illuminate\Http\Request;

class IngredientInciMapController extends Controller
{
    public function destroy($id)
    {
        if (!auth()->user()->can('delete ingredient inci map')) {
            abort(403, 'Unauthorized action.');
        }

        $map = IngredientInciMap::findOrFail($id);
        $map->delete();

        return response()->json(['message' => 'INCINAME berhasil dihapus']);
    }
}
