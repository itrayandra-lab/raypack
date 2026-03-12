<?php

namespace App\Http\Controllers\Admin\RnD;

use App\Http\Controllers\Controller;
use App\Models\Formula;
use App\Models\FormulaDetail;
use App\Models\Supplier;
use App\Models\Customer;
use App\Models\Employee;
use App\Models\Company;
use App\Models\Brand;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Yajra\DataTables\Facades\DataTables;

class MonitoringRnDController extends Controller
{
    public function index(Request $request)
    {
        abort_unless(Auth::user()->can('monitoring formulas'), 403);

        $user = Auth::user();

        if ($request->ajax()) {
            if ($request->has('get_counts')) {
                return $this->getStatusCounts();
            }

            $query = FormulaDetail::with([
                'formula.sampleRequest.brand', 
                'formula.customer', 
                'formula.formulator', 
                'formula.operator',
                'ingredientMaster',
                'supplier'
            ])->whereHas('formula', function($q) use ($user) {
                $q->orderBy('created_at', 'desc');
                // Apply company filter through sample request
                $this->applyCompanyFilterToFormula($q, $user);
            });

            // Apply filters
            if ($request->has('status_filter') && $request->status_filter !== 'all') {
                $query->whereHas('formula', function($q) use ($request) {
                    $q->where('status', $request->status_filter);
                });
            }

            if ($request->has('supplier_filter') && $request->supplier_filter !== 'all') {
                $query->where('supplier_id', $request->supplier_filter);
            }

            if ($request->has('customer_filter') && $request->customer_filter !== 'all') {
                $query->whereHas('formula', function($q) use ($request) {
                    $q->where('customer_id', $request->customer_filter);
                });
            }

            if ($request->has('brand_filter') && $request->brand_filter !== 'all') {
                $query->whereHas('formula.sampleRequest', function($q) use ($request) {
                    $q->where('brand_id', $request->brand_filter);
                });
            }

            if ($request->has('formulator_filter') && $request->formulator_filter !== 'all') {
                $query->whereHas('formula', function($q) use ($request) {
                    $q->where('formulator_id', $request->formulator_filter);
                });
            }

            if ($request->has('operator_filter') && $request->operator_filter !== 'all') {
                $query->whereHas('formula', function($q) use ($request) {
                    $q->where('operator_id', $request->operator_filter);
                });
            }

            if ($request->has('ingredient_filter') && $request->ingredient_filter !== 'all') {
                $query->where('ingredient_master_id', $request->ingredient_filter);
            }

            if ($request->has('start_date') && $request->start_date) {
                $query->whereHas('formula', function($q) use ($request) {
                    $q->whereDate('created_at', '>=', $request->start_date);
                });
            }

            if ($request->has('end_date') && $request->end_date) {
                $query->whereHas('formula', function($q) use ($request) {
                    $q->whereDate('created_at', '<=', $request->end_date);
                });
            }

            return DataTables::of($query)
                ->addIndexColumn()
                ->filter(function ($query) use ($request) {
                    if ($request->has('search') && $request->search['value'] != '') {
                        $searchValue = $request->search['value'];
                        
                        $query->where(function($q) use ($searchValue) {
                            $q->whereHas('formula', function($formulaQuery) use ($searchValue) {
                                $formulaQuery->where('formula_no', 'like', "%{$searchValue}%")
                                           ->orWhere('product_name', 'like', "%{$searchValue}%")
                                           // Search in sample request no_request
                                           ->orWhereHas('sampleRequest', function($sampleQuery) use ($searchValue) {
                                               $sampleQuery->where('no_request', 'like', "%{$searchValue}%");
                                           })
                                           // Search in brand name
                                           ->orWhereHas('sampleRequest.brand', function($brandQuery) use ($searchValue) {
                                               $brandQuery->where('brand_name', 'like', "%{$searchValue}%");
                                           });
                            })
                            ->orWhereHas('ingredientMaster', function($ingredientQuery) use ($searchValue) {
                                $ingredientQuery->where('name', 'like', "%{$searchValue}%");
                            })
                            ->orWhereHas('supplier', function($supplierQuery) use ($searchValue) {
                                $supplierQuery->where('supplier_name', 'like', "%{$searchValue}%");
                            });
                        });
                    }
                })
                ->addColumn('formula_info', function ($row) {
                    $formula = $row->formula;
                    if (!$formula) return '-';
                    
                    $customer = $formula->customer ? $formula->customer->full_name : '-';
                    $formulator = $formula->formulator ? $formula->formulator->name : '-';
                    $operator = $formula->operator ? $formula->operator->name : '-';
                    $createdDate = $formula->created_at ? $formula->created_at->format('d/m/Y') : '-';
                    
                    $html = '<div style="line-height: 1.6;">';
                    $html .= '<strong class="text-primary"><a href="' . route('monitoring-rnd.show', $formula->id) . '" style="text-decoration: none;">' . $formula->formula_no . '</a></strong><br>';
                    $html .= '<small class="text-muted"><i class="fa fa-calendar"></i> ' . $createdDate . '</small><br>';
                    $html .= '<small class="text-muted"><i class="fa fa-building"></i> ' . $customer . '</small><br>';
                    $html .= '<small class="text-muted"><i class="fa fa-user"></i> F: ' . $formulator . ' | O: ' . $operator . '</small><br>';
                    $html .= '<div style="margin-top: 8px;">';
                    $html .= '<a href="' . route('monitoring-rnd.show', $formula->id) . '" class="btn btn-primary btn-xs">';
                    $html .= '<i class="fa fa-eye"></i> Detail';
                    $html .= '</a>';
                    $html .= '</div>';
                    $html .= '</div>';
                    $html .= '<span class="formula-id" data-formula-id="' . $formula->id . '" style="display:none;"></span>';
                    
                    return $html;
                })
                ->addColumn('product_info', function ($row) {
                    $formula = $row->formula;
                    if (!$formula) return '-';
                    
                    $brand = ($formula->sampleRequest && $formula->sampleRequest->brand) ? $formula->sampleRequest->brand->brand_name : '';
                    $requestNo = $formula->sampleRequest ? $formula->sampleRequest->no_request : '-';
                    $statusBadge = '<span class="badge ' . $formula->status_color . '">' . $formula->status_label . '</span>';
                    
                    return '
                        <div>
                            <strong class="text-primary">' . $formula->product_name . '</strong><br>
                            <small>Request: ' . $requestNo . '</small><br>
                            <small>Brand: ' . $brand . '</small><br>
                            ' . $statusBadge . '
                        </div>
                    ';
                })
                ->addColumn('ingredient_info', function ($row) {
                    $ingredientName = $row->ingredientMaster ? $row->ingredientMaster->name : '-';
                    $phase = $row->phase ?: '-';
                    
                    $html = '<div>';
                    $html .= '<strong>' . $ingredientName . '</strong>';
                    $html .= '<br><small class="text-muted">Phase: ' . $phase . '</small>';
                    $html .= '</div>';
                    
                    return $html;
                })
                ->addColumn('percentage_info', function ($row) {
                    return '<strong>' . rtrim(rtrim(number_format($row->percentage, 3), '0'), '.') . '%</strong>';
                })
                ->addColumn('supplier_info', function ($row) {
                    return $row->supplier ? $row->supplier->supplier_name : '-';
                })
                ->addColumn('action', function ($row) {
                    if (!$row->formula) return '-';
                    return '<a href="' . route('formulas.show', $row->formula->id) . '" class="btn btn-primary btn-xs">
                                <i class="fa fa-eye"></i> Detail
                            </a>';
                })
                ->rawColumns(['formula_info', 'product_info', 'ingredient_info', 'percentage_info', 'supplier_info', 'action'])
                ->make(true);
        }

        // Calculate stats with company filter
        $statsQuery = Formula::query();
        $this->applyCompanyFilterToFormula($statsQuery, $user);
        
        $stats = [
            'total_count' => $statsQuery->count(),
            'draft_count' => (clone $statsQuery)->where('status', 'draft')->count(),
            'checking_count' => (clone $statsQuery)->where('status', 'checking')->count(),
            'release_count' => (clone $statsQuery)->where('status', 'release')->count(),
            'update_count' => (clone $statsQuery)->where('status', 'update')->count(),
        ];

        $statusCounts = [
            'draft' => $stats['draft_count'],
            'checking' => $stats['checking_count'],
            'release' => $stats['release_count'],
            'update' => $stats['update_count']
        ];

        $totalCount = $stats['total_count'];

        // Get filter options
        $suppliers = Supplier::orderBy('supplier_name')->get();
        $customers = Customer::orderBy('nama_customer')->get();
        $brands = Brand::orderBy('brand_name')->get();
        $formulators = Employee::whereHas('user', function($q) {
            $q->whereHas('roles', function($roleQuery) {
                $roleQuery->where('name', 'like', '%rnd%');
            });
        })->orderBy('name')->get();
        $operators = Employee::whereHas('user', function($q) {
            $q->whereHas('roles', function($roleQuery) {
                $roleQuery->where('name', 'like', '%rnd%');
            });
        })->orderBy('name')->get();
        $ingredients = \App\Models\IngredientMaster::orderBy('name')->get();

        $page = 'Monitoring RnD';
        return view('pages.admin.rnd.monitoring.index', compact(
            'page', 'stats', 'statusCounts', 'totalCount', 
            'suppliers', 'customers', 'brands', 'formulators', 'operators', 'ingredients'
        ));
    }

    public function getStatusCounts()
    {
        $user = Auth::user();
        
        $statsQuery = Formula::query();
        $this->applyCompanyFilterToFormula($statsQuery, $user);
        
        $statusCounts = [
            'draft' => (clone $statsQuery)->where('status', 'draft')->count(),
            'checking' => (clone $statsQuery)->where('status', 'checking')->count(),
            'release' => (clone $statsQuery)->where('status', 'release')->count(),
            'update' => (clone $statsQuery)->where('status', 'update')->count()
        ];

        $totalCount = $statsQuery->count();

        return response()->json([
            'counts' => $statusCounts,
            'total' => $totalCount
        ]);
    }

    public function show($id)
    {
        abort_unless(Auth::user()->can('monitoring formulas'), 403);
        
        $user = Auth::user();
        
        $query = Formula::with([
            'sampleRequest.brand', 
            'customer.salesPic', 
            'formulator', 
            'operator', 
            'sales',
            'creator',
            'updater',
            'details.ingredientMaster',
            'details.function',
            'details.supplier',
            'procedures'
        ]);
        
        $this->applyCompanyFilterToFormula($query, $user);
        
        $formula = $query->findOrFail($id);
        
        $page = 'Detail Monitoring RnD';
        return view('pages.admin.rnd.monitoring.show', compact('formula', 'page'));
    }

    public function ingredientDetail($id)
    {
        abort_unless(Auth::user()->can('monitoring formulas'), 403);
        
        $ingredient = \App\Models\IngredientMaster::with([
            'inciMaps.ingredientFunction',
            'technicalIngredients.supplier',
            'functions'
        ])->findOrFail($id);
        
        $html = view('pages.admin.rnd.monitoring.partials.ingredient-detail', compact('ingredient'))->render();
        
        return response()->json(['html' => $html]);
    }

    private function applyCompanyFilterToFormula($query, $user = null)
    {
        if (!$user) {
            $user = Auth::user();
        }
        
        $activeCompanyId = session('active_company_id');
        
        if (!$activeCompanyId) {
            $activeCompanyId = $user->getActiveCompanyId();
        }
        
        $isExcludedRole = $user->hasRole(['Super Admin', 'IT Raycorp']);
        
        if ($activeCompanyId === 'all') {
            if (!$isExcludedRole) {
                $userCompanies = $user->companies()->get();
                $companyCodes = $userCompanies->pluck('code')->filter()->toArray();
                
                if (!empty($companyCodes)) {
                    $query->where(function($q) use ($companyCodes) {
                        // Filter by sample request company code
                        $q->whereHas('sampleRequest', function($sampleQuery) use ($companyCodes) {
                            $sampleQuery->where(function($sq) use ($companyCodes) {
                                foreach ($companyCodes as $code) {
                                    $sq->orWhereRaw('LEFT(no_request, 3) = ?', [$code]);
                                }
                            });
                        })
                        // Also include formulas without sample request (innovation formulas)
                        ->orWhereNull('sample_request_id');
                    });
                }
            }
        } elseif ($activeCompanyId) {
            $company = Company::find($activeCompanyId);
            if ($company && $company->code) {
                $query->where(function($q) use ($company) {
                    // Filter by sample request company code
                    $q->whereHas('sampleRequest', function($sampleQuery) use ($company) {
                        $sampleQuery->whereRaw('LEFT(no_request, 3) = ?', [$company->code]);
                    })
                    // Also include formulas without sample request (innovation formulas)
                    ->orWhereNull('sample_request_id');
                });
            }
        }
        
        return $query;
    }
}