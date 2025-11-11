<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Carbon\Carbon;

class HomeController extends Controller
{
    public function index()
    {
        $user = auth()->user();
        $welcomeMessage = "Welcome, {$user->name}! Here is your complete business overview.";

        $totalCustomers = DB::table('customers')->count();
        $totalSuppliers = DB::table('suppliers')->count();
        $totalRawMaterials = DB::table('raw_materials')->count();
        $totalFormulations = DB::table('formulations')->count();
        $pendingSampleRequests = DB::table('request_samples')->where('status', 'pending')->count();
        $pendingDeliveries = DB::table('delivery_notes')->where('status', 'pending')->count(); 

        
        $customerData = DB::table('customers')
            ->select(DB::raw('COUNT(id) as count'), DB::raw("DATE_FORMAT(created_at, '%Y-%m') as month_year"))
            ->where('created_at', '>=', Carbon::now()->subMonths(12))
            ->groupBy('month_year')->orderBy('month_year', 'asc')->get();
        
        $customerLabels = $customerData->pluck('month_year');
        $customerCounts = $customerData->pluck('count');

        $sampleData = DB::table('request_samples')
            ->select(DB::raw('COUNT(id) as count'), DB::raw("DATE_FORMAT(created_at, '%Y-%m') as month_year"))
            ->where('created_at', '>=', Carbon::now()->subMonths(12))
            ->groupBy('month_year')->orderBy('month_year', 'asc')->get();

        $sampleLabels = $sampleData->pluck('month_year');
        $sampleCounts = $sampleData->pluck('count');

        $sampleStatusData = DB::table('request_samples')
            ->select('status', DB::raw('count(*) as count'))
            ->whereNotNull('status')->groupBy('status')->get();
        
        $sampleStatusLabels = $sampleStatusData->pluck('status');
        $sampleStatusCounts = $sampleStatusData->pluck('count');

        $categoryData = DB::table('request_samples')
            ->join('category_product', 'request_samples.category_id', '=', 'category_product.id')
            ->select('category_product.name', DB::raw('count(*) as count'))
            ->groupBy('category_product.name')->get();
        
        $categoryLabels = $categoryData->pluck('name');
        $categoryCounts = $categoryData->pluck('count');

        $halalData = DB::table('raw_material_details')
            ->select(DB::raw('CASE 
                    WHEN is_halal = 1 THEN "Halal Certified"
                    WHEN is_halal = 0 THEN "Not Halal"
                    ELSE "Unknown"
                END as status'), 
                DB::raw('count(*) as count')
            )
            ->groupBy('status')->get();

        $halalLabels = $halalData->pluck('status');
        $halalCounts = $halalData->pluck('count');

        $formulatorData = DB::table('formulations')
            ->join('users', 'formulations.formulator_id', '=', 'users.id')
            ->select('users.name', DB::raw('count(*) as count'))
            ->whereNotNull('formulations.formulator_id')
            ->groupBy('users.name')
            ->orderBy('count', 'desc')
            ->limit(5)
            ->get();
        
        $formulatorLabels = $formulatorData->pluck('name');
        $formulatorCounts = $formulatorData->pluck('count');


        return view('pages.admin.home.index', [
            'page' => 'Dashboard',
            'user' => $user,
            'welcomeMessage' => $welcomeMessage,
            
            'totalCustomers' => $totalCustomers,
            'totalSuppliers' => $totalSuppliers,
            'totalRawMaterials' => $totalRawMaterials,
            'totalFormulations' => $totalFormulations,
            'pendingSampleRequests' => $pendingSampleRequests,
            'pendingDeliveries' => $pendingDeliveries,

            'customerLabels' => $customerLabels,
            'customerCounts' => $customerCounts,
            'sampleLabels' => $sampleLabels,
            'sampleCounts' => $sampleCounts,
            'sampleStatusLabels' => $sampleStatusLabels,
            'sampleStatusCounts' => $sampleStatusCounts,
            'categoryLabels' => $categoryLabels,
            'categoryCounts' => $categoryCounts,
            'halalLabels' => $halalLabels,
            'halalCounts' => $halalCounts,
            'formulatorLabels' => $formulatorLabels,
            'formulatorCounts' => $formulatorCounts,
        ]);
    }
}