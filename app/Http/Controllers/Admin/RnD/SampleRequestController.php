<?php

namespace App\Http\Controllers\Admin\RnD;

use App\Http\Controllers\Controller;
use App\Models\Brand;
use App\Models\Customer;
use App\Models\Material;
use App\Models\PackagingType;
use App\Models\ProductCategory;
use App\Models\Notification;
use App\Models\SampleRequest;
use App\Models\Uom;
use App\Models\User;
use App\Traits\MasterAttributeTrait;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Yajra\DataTables\Facades\DataTables;

class SampleRequestController extends Controller
{
    use MasterAttributeTrait;
    public function index(Request $request)
    {
        abort_unless(Auth::user()->can('view rnd sample requests'), 403);
        
        $user = Auth::user();
        
        if ($request->ajax()) {
            $query = SampleRequest::with(['customer', 'brand', 'category', 'creator.employee.division'])
                ->orderBy('created_at', 'desc');
            
            $query = $this->applyCompanyFilter($query, $user);
            
            if ($request->has('status_filter') && $request->status_filter !== 'all') {
                if ($request->status_filter === 'new') {
                    $query->where('status', 'new')
                          ->whereHas('creator.employee.division', function($divQuery) {
                              $divQuery->whereIn('code_div', ['RND', 'R&D']);
                          });
                } else {
                    $query->where('status', $request->status_filter);
                }
            } else {
                $query->where(function($q) {
                    $q->where('status', '!=', 'new')
                      ->orWhere(function($newQuery) {
                          $newQuery->where('status', 'new')
                                   ->whereHas('creator.employee.division', function($divQuery) {
                                       $divQuery->whereIn('code_div', ['RND', 'R&D']);
                                   });
                      });
                });
            }
            
            $requests = $query->get();
            
            return DataTables::of($query)
                ->addIndexColumn()
                ->addColumn('no_request_link', function($row) {
                    return '<a href="'.route('rnd.sample-requests.show', $row->id).'" class="text-primary" title="Lihat Detail">
                                <strong>'.$row->no_request.'</strong>
                            </a>';
                })
                ->addColumn('customer_brand', function($row) {
                    $customer = $row->customer ? '<strong>' . $row->customer->full_name . '</strong>' : '-';
                    $brand    = $row->brand ? '<small class="text-muted"><i class="fa fa-tag"></i> ' . $row->brand->brand_name . '</small>' : '';
                    return $customer . ($brand ? '<br>' . $brand : '');
                })
                ->addColumn('product_category', function($row) {
                    $product  = $row->product_name ? '<strong>' . $row->product_name . '</strong>' : '-';
                    $category = $row->category ? '<small class="text-muted"><i class="fa fa-folder-o"></i> ' . $row->category->category_name . '</small>' : '';
                    return $product . ($category ? '<br>' . $category : '');
                })
                ->addColumn('sales_division', function($row) {
                    $isRnd = ($row->request_source === 'rnd') || str_starts_with($row->no_request, 'RND');

                    if ($row->is_innovation) {
                        $sales = '<em class="text-muted">Produk Inovasi</em>';
                    } elseif ($isRnd) {
                        $sales = '';
                    } else {
                        $sales = $row->customer && $row->customer->salesPic
                            ? '<strong>' . $row->customer->salesPic->name . '</strong>'
                            : '-';
                    }
                    $division = $row->creator && $row->creator->employee && $row->creator->employee->division
                        ? '<small class="text-muted"><i class="fa fa-building-o"></i> ' . $row->creator->employee->division->division_name . '</small>'
                        : '';
                    return $sales . ($division ? '<br>' . $division : '');
                })
                ->addColumn('created_date', function($row) {
                    return $row->created_at ? $row->created_at->format('d/m/Y H:i') : '-';
                })
                ->addColumn('status_badge', function($row) {
                    $statusLabels = [
                        'new' => 'Baru',
                        'pending' => 'Menunggu Review',
                        'release' => 'Disetujui',
                        'reject' => 'Ditolak',
                        'cancel' => 'Dibatalkan',
                        'hold' => 'Hold'
                    ];
                    $statusColors = [
                        'new' => 'badge-info',
                        'pending' => 'badge-warning',
                        'release' => 'badge-success',
                        'reject' => 'badge-danger',
                        'cancel' => 'badge-secondary',
                        'hold' => 'badge-primary'
                    ];
                    $label = $statusLabels[$row->status] ?? $row->status;
                    $color = $statusColors[$row->status] ?? 'badge-secondary';
                    
                    $indicator = '';
                    if ($row->status === 'pending') {
                        $indicator = ' <i class="fa fa-exclamation-triangle text-warning" title="Perlu Review"></i>';
                    }
                    
                    return '<span class="badge ' . $color . '">' . $label . '</span>' . $indicator;
                })
                ->addColumn('target_price_display', function($row) {
                    return $row->target_price ? 'Rp ' . number_format($row->target_price, 0, ',', '.') : '-';
                })
                ->addColumn('action', function($row) {
                    $user = Auth::user();
                    $actions = '';

                    // Unread message badge (1 minggu terakhir)
                    $conv = \App\Models\Conversation::where('context_type', \App\Models\SampleRequest::class)
                        ->where('context_id', $row->id)->first();
                    if ($conv) {
                        $unread = \App\Models\Message::where('conversation_id', $conv->id)
                            ->where('created_at', '>=', now()->subWeek())
                            ->whereDoesntHave('reads', fn($q) => $q->where('user_id', auth()->id()))
                            ->count();
                        if ($unread > 0) {
                            $actions .= '<a href="'.route('rnd.sample-requests.show', $row->id).'#diskusi" class="btn btn-default btn-xs" title="'.$unread.' pesan belum dibaca" style="position:relative;">
                                            <i class="fa fa-comments"></i>
                                            <span style="position:absolute;top:-6px;right:-6px;background:#e74c3c;color:#fff;border-radius:50%;width:16px;height:16px;font-size:10px;display:flex;align-items:center;justify-content:center;font-weight:700;">'.($unread > 9 ? '9+' : $unread).'</span>
                                        </a>';
                        }
                    }

                    if (Auth::user()->can('view rnd sample requests')) {
                        $actions .= '<a href="'.route('rnd.sample-requests.show', $row->id).'" class="btn btn-info btn-xs" title="Lihat Detail">
                                        <i class="fa fa-eye"></i>
                                    </a>';
                    }
                    
                    if (Auth::user()->can('edit rnd sample requests') && ($user->hasRole(['Super Admin', 'IT Raycorp']) || $row->created_by == $user->id)) {
                        $actions .= '<a href="'.route('rnd.sample-requests.edit', $row->id).'" class="btn btn-warning btn-xs" title="Edit">
                                        <i class="fa fa-edit"></i>
                                    </a>';
                    }
                    
                    if (Auth::user()->can('delete rnd sample requests') && ($user->hasRole(['Super Admin', 'IT Raycorp']) || $row->created_by == $user->id) && in_array($row->status, ['new', 'pending'])) {
                        $actions .= '<form action="'.route('rnd.sample-requests.destroy', $row->id).'" method="POST" style="display: inline;">
                                        '.csrf_field().'
                                        '.method_field('DELETE').'
                                        <button type="submit" class="btn btn-danger btn-xs delete-request" title="Hapus">
                                            <i class="fa fa-trash"></i>
                                        </button>
                                    </form>';
                    }
                    
                    if (empty($actions)) {
                        $actions = '<span class="text-muted">-</span>';
                    }
                    
                    return '<div style="display:flex;gap:4px;flex-wrap:wrap;">' . $actions . '</div>';
                })
                ->rawColumns(['no_request_link', 'customer_brand', 'product_category', 'sales_division', 'status_badge', 'action'])
                ->filterColumn('customer_brand', function($query, $keyword) {
                    $query->where(function($q) use ($keyword) {
                        $q->whereHas('customer', fn($c) => $c->where('nama_customer', 'like', "%{$keyword}%"))
                          ->orWhereHas('brand', fn($b) => $b->where('brand_name', 'like', "%{$keyword}%"));
                    });
                })
                ->filterColumn('product_category', function($query, $keyword) {
                    $query->where(function($q) use ($keyword) {
                        $q->where('product_name', 'like', "%{$keyword}%")
                          ->orWhereHas('category', fn($c) => $c->where('category_name', 'like', "%{$keyword}%"));
                    });
                })
                ->filterColumn('sales_division', function($query, $keyword) {
                    $query->where(function($q) use ($keyword) {
                        $q->whereHas('customer.salesPic', fn($s) => $s->where('name', 'like', "%{$keyword}%"))
                          ->orWhereHas('creator.employee.division', fn($d) => $d->where('division_name', 'like', "%{$keyword}%"));
                    });
                })
                ->make(true);
        }

        $statusCountsQuery = SampleRequest::selectRaw('status, COUNT(*) as count');
        $statusCountsQuery = $this->applyCompanyFilter($statusCountsQuery, $user);
        
        $statusCounts = $statusCountsQuery->groupBy('status')
            ->pluck('count', 'status')
            ->toArray();

        $rndNewCountQuery = SampleRequest::where('status', 'new')
            ->whereHas('creator.employee.division', function($divQuery) {
                $divQuery->whereIn('code_div', ['RND', 'R&D']);
            });
        $rndNewCountQuery = $this->applyCompanyFilter($rndNewCountQuery, $user);
        $rndNewCount = $rndNewCountQuery->count();

        $statusCounts['new'] = $rndNewCount;

        $totalCountQuery = SampleRequest::where(function($q) {
            $q->where('status', '!=', 'new')
              ->orWhere(function($newQuery) {
                  $newQuery->where('status', 'new')
                           ->whereHas('creator.employee.division', function($divQuery) {
                               $divQuery->whereIn('code_div', ['RND', 'R&D']);
                           });
              });
        });
        $totalCountQuery = $this->applyCompanyFilter($totalCountQuery, $user);
        $totalCount = $totalCountQuery->count();

        $stats = [
            'pending_count' => $statusCounts['pending'] ?? 0,
            'new_count' => $rndNewCount,
            'total_count' => $totalCount
        ];

        $page = 'Review Sample Request';
        return view('pages.admin.rnd.sample_request.index', compact('page', 'stats', 'statusCounts', 'totalCount'));
    }

    public function create()
    {
        abort_unless(Auth::user()->can('create rnd sample requests'), 403);

        $page = 'Buat Sample Request (R&D)';
        $customers = Customer::all();
        $brands = Brand::all();
        $categories = ProductCategory::all();
        $primaryPackaging = PackagingType::where('type', 'Primary Master')->where('is_active', true)->get();
        $finishingAccessories = PackagingType::where('type', 'Packaging Features')->where('is_active', true)->get();
        $uoms = Uom::all();
        $materials = \App\Models\Material::all();
        $appMechs = $this->getAttributesByGroup('APP_MECH');
        
        return view('pages.admin.rnd.sample_request.create', compact(
            'page', 'customers', 'brands', 'categories', 'primaryPackaging', 'finishingAccessories', 'uoms', 'materials', 'appMechs'
        ));
    }

    public function store(Request $request)
    {
        abort_unless(Auth::user()->can('create rnd sample requests'), 403);

        $user = Auth::user();

        $request->validate([
            'customer_id' => 'required|exists:m_customer,id',
            'brand_id' => 'nullable|exists:m_brand,id',
            'app_mech_id' => 'nullable|exists:m_attribute,id',
            'product_name' => 'required|string|max:255',
            'type_request' => 'required|string|max:255',
            'product_purpose' => 'required|string',
            'category_id' => 'required|exists:m_product_category,id',
            'benchmark' => 'nullable|string',
            'target_price' => 'nullable|numeric|min:0',
            'distribution_channel' => 'nullable|string|max:255',
            'launching_schedule' => 'nullable|date',
            'skin_type' => 'nullable|string|max:255',
            'product_application' => 'nullable|string|max:255',
            'claim' => 'nullable|string',
            'how_to_use' => 'nullable|string',
            'color' => 'nullable|string|max:255',
            'fragrance' => 'nullable|string|max:255',
            'formulation' => 'nullable|string|max:255',
            'netto_value' => 'nullable|numeric|min:0',
            'netto_uom_id' => 'nullable|exists:m_uom,id',
            'active_ingredients' => 'nullable|string',
            'primary_pkg_ids' => 'nullable|array',
            'primary_pkg_ids.*' => 'exists:m_packaging_type,id',
            'secondary_pkg_ids' => 'nullable|array',
            'secondary_pkg_ids.*' => 'exists:m_packaging_type,id',
            'note_marketing' => 'nullable|string',
            'note_rnd' => 'nullable|string',
            'status' => 'required|in:new,pending,release,reject,cancel'
        ]);

        $data = $request->except(['primary_pkg_ids', 'secondary_pkg_ids']);
        $data['no_request'] = $this->generateRndRequestNumber();
        $data['created_by'] = $user->id;

        if ($request->has('primary_pkg_ids') && is_array($request->primary_pkg_ids)) {
            $data['primary_pkg_id'] = implode(',', $request->primary_pkg_ids);
        }

        if ($request->has('secondary_pkg_ids') && is_array($request->secondary_pkg_ids)) {
            $data['secondary_pkg_id'] = implode(',', $request->secondary_pkg_ids);
        } else {
            $data['secondary_pkg_id'] = null;
        }

        SampleRequest::create($data);

        return redirect()->route('rnd.sample-requests.index')
            ->with('success', 'Sample Request berhasil dibuat');
    }

    public function show($id)
    {
        abort_unless(Auth::user()->can('view rnd sample requests'), 403);
        
        $sampleRequest = SampleRequest::with([
            'customer', 'brand', 'category', 
            'creator', 'updater', 'nettoUom'
        ])->findOrFail($id);
        
        $page = 'Detail Sample Request';
        return view('pages.admin.rnd.sample_request.show', compact('page', 'sampleRequest'));
    }

    public function edit($id)
    {
        abort_unless(Auth::user()->can('edit rnd sample requests'), 403);
        
        $user = Auth::user();
        $sampleRequest = SampleRequest::findOrFail($id);
        
        if (!$user->hasRole('Super Admin') && $sampleRequest->created_by != $user->id) {
            abort(403, 'Anda hanya bisa edit request yang Anda buat sendiri.');
        }

        $page = 'Edit Sample Request';
        $customers = Customer::all();
        $brands = Brand::all();
        $categories = ProductCategory::all();
        $primaryPackaging = PackagingType::where('type', 'Primary Master')->where('is_active', true)->get();
        $secondaryPackaging = PackagingType::where('type', 'Secondary Master')->where('is_active', true)->get();
        $finishingAccessories = PackagingType::where('type', 'Packaging Features')->where('is_active', true)->get();
        $uoms = Uom::all();
        $materials = Material::all();
        $appMechs = $this->getAttributesByGroup('APP_MECH');
        
        return view('pages.admin.rnd.sample_request.edit', compact(
            'page', 'sampleRequest', 'customers', 'brands', 'categories', 'primaryPackaging', 'finishingAccessories', 'uoms', 'materials', 'appMechs'
        ));
    }

    public function update(Request $request, $id)
    {
        abort_unless(Auth::user()->can('edit rnd sample requests'), 403);
        
        $user = Auth::user();
        $sampleRequest = SampleRequest::findOrFail($id);
        
        if (!$user->hasRole('Super Admin') && $sampleRequest->created_by != $user->id) {
            abort(403, 'Anda hanya bisa edit request yang Anda buat sendiri.');
        }
        
        $request->validate([
            'customer_id' => 'required|exists:m_customer,id',
            'brand_id' => 'nullable|exists:m_brand,id',
            'app_mech_id' => 'nullable|exists:m_attribute,id',
            'product_name' => 'required|string|max:150',
            'type_request' => 'required|string|max:255',
            'product_purpose' => 'required|string',
            'category_id' => 'required|exists:m_product_category,id',
            'benchmark' => 'nullable|string',
            'target_price' => 'nullable|numeric|min:0',
            'distribution_channel' => 'nullable|string|max:255',
            'launching_schedule' => 'nullable|date',
            'skin_type' => 'nullable|string|max:255',
            'product_application' => 'nullable|string|max:255',
            'claim' => 'nullable|string',
            'how_to_use' => 'nullable|string',
            'color' => 'nullable|string|max:255',
            'fragrance' => 'nullable|string|max:255',
            'formulation' => 'nullable|string|max:255',
            'netto_value' => 'nullable|numeric|min:0',
            'netto_uom_id' => 'nullable|exists:m_uom,id',
            'active_ingredients' => 'nullable|string',
            'primary_pkg_ids' => 'nullable|array',
            'primary_pkg_ids.*' => 'exists:m_packaging_type,id',
            'secondary_pkg_ids' => 'nullable|array',
            'secondary_pkg_ids.*' => 'exists:m_packaging_type,id',
            'note_marketing' => 'nullable|string',
            'note_rnd' => 'nullable|string',
            'status' => 'required|in:new,pending,release,reject,cancel'
        ]);

        $data = $request->except(['primary_pkg_ids', 'secondary_pkg_ids']);
        $data['updated_by'] = $user->id;

        if ($request->has('primary_pkg_ids') && is_array($request->primary_pkg_ids)) {
            $data['primary_pkg_id'] = implode(',', $request->primary_pkg_ids);
        } else {
            $data['primary_pkg_id'] = null;
        }

        if ($request->has('secondary_pkg_ids') && is_array($request->secondary_pkg_ids)) {
            $data['secondary_pkg_id'] = implode(',', $request->secondary_pkg_ids);
        } else {
            $data['secondary_pkg_id'] = null;
        }

        $sampleRequest->update($data);

        return redirect()->route('rnd.sample-requests.index')
            ->with('success', 'Sample Request berhasil diperbarui');
    }

    public function processReview(Request $request, $id)
    {
        abort_unless(Auth::user()->can('edit rnd sample requests'), 403);
        
        $user = Auth::user();
        $sampleRequest = SampleRequest::whereIn('status', ['pending', 'hold'])->findOrFail($id);
        
        $request->validate([
            'status' => 'required|in:release,reject,hold',
            'note_rnd' => [
                'nullable', 'string',
                function ($attribute, $value, $fail) use ($request) {
                    if ($request->status === 'hold' && empty($value)) {
                        $fail('Alasan hold wajib diisi.');
                    }
                }
            ]
        ]);

        $sampleRequest->update([
            'status' => $request->status,
            'note_rnd' => $request->note_rnd,
            'updated_by' => $user->id
        ]);

        $notifType = match($request->status) {
            'release' => 'success',
            'reject'  => 'danger',
            'hold'    => 'warning',
            default   => 'info'
        };

        $statusLabel = match($request->status) {
            'release' => 'disetujui',
            'reject'  => 'ditolak',
            'hold'    => 'ditahan (hold)',
            default   => $request->status
        };

        $notifMsg = $request->status === 'hold' && $request->note_rnd
            ? $request->note_rnd
            : "Sample Request #{$sampleRequest->id} telah {$statusLabel} oleh {$user->name}";

        Notification::create([
            'title'          => "Sample Request {$statusLabel}",
            'message'        => $notifMsg,
            'type'           => $notifType,
            'redirect_url'   => route('marketing.sample-requests.show', $sampleRequest->id),
            'from_user_id'   => $user->id,
            'to_user_id'     => $sampleRequest->created_by,
        ]);

        $statusText = match($request->status) {
            'release' => 'disetujui',
            'reject'  => 'ditolak',
            'hold'    => 'ditahan (hold)',
            default   => $request->status
        };
        
        return redirect()->route('rnd.sample-requests.show', $id)
            ->with('success', "Sample Request berhasil {$statusText}");
    }

    public function destroy($id)
    {
        abort_unless(Auth::user()->can('delete rnd sample requests'), 403);
        
        $user = Auth::user();
        $sampleRequest = SampleRequest::findOrFail($id);
        
        if (!$user->hasRole('Super Admin') && $sampleRequest->created_by != $user->id) {
            abort(403, 'Anda hanya bisa hapus request yang Anda buat sendiri.');
        }
        
        if (!in_array($sampleRequest->status, ['new', 'pending'])) {
            return response()->json(['error' => 'Hanya request dengan status Baru atau Pending yang bisa dihapus'], 400);
        }

        $sampleRequest->delete();

        return response()->json(['message' => 'Sample Request berhasil dihapus']);
    }

    public function getStatusCounts()
    {
        abort_unless(Auth::user()->can('view rnd sample requests'), 403);
        
        $statusCounts = SampleRequest::selectRaw('status, COUNT(*) as count')
            ->groupBy('status')
            ->pluck('count', 'status')
            ->toArray();

        $rndNewCount = SampleRequest::where('status', 'new')
            ->whereHas('creator.employee.division', function($divQuery) {
                $divQuery->whereIn('code_div', ['RND', 'R&D']);
            })
            ->count();

        $statusCounts['new'] = $rndNewCount;

        $totalCount = SampleRequest::where(function($q) {
            $q->where('status', '!=', 'new')
              ->orWhere(function($newQuery) {
                  $newQuery->where('status', 'new')
                           ->whereHas('creator.employee.division', function($divQuery) {
                               $divQuery->whereIn('code_div', ['RND', 'R&D']);
                           });
              });
        })->count();

        return response()->json([
            'counts' => $statusCounts,
            'total' => $totalCount
        ]);
    }

    public function createPackaging(Request $request)
    {
        $request->validate([
            'package_name' => 'required|string|max:255',
            'material_id' => 'required|exists:m_material,id',
            'type' => 'required|in:Primary,Primary Master,Secondary,Secondary Master',
            'capacity_value' => 'nullable|numeric|min:0',
            'uom_id' => 'nullable|exists:m_uom,id',
            'capacity' => 'nullable|string|max:255'
        ]);

        $packaging = PackagingType::create([
            'package_name' => $request->package_name,
            'material_id' => $request->material_id,
            'type' => $request->type,
            'capacity_value' => $request->capacity_value,
            'uom_id' => $request->uom_id,
            'capacity' => $request->capacity,
            'material' => \App\Models\Material::find($request->material_id)->name ?? ''
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Kemasan berhasil ditambahkan',
            'packaging' => [
                'id' => $packaging->id,
                'package_name' => $packaging->package_name,
                'type' => $packaging->type
            ]
        ]);
    }

    public function searchPackaging(Request $request)
    {
        $type = $request->get('type', 'Primary Master');
        $search = $request->get('search', '');
        
        $query = PackagingType::where('type', $type);
        
        if ($search) {
            $query->where('package_name', 'like', '%' . $search . '%');
        }
        
        $packaging = $query->limit(10)->get();
        
        return response()->json([
            'results' => $packaging->map(function($item) {
                return [
                    'id' => $item->id,
                    'text' => $item->package_name
                ];
            })
        ]);
    }
    
    private function generateRndRequestNumber()
    {
        $year = date('y');
        $companyCode = 'RND';
        
        $lastRequest = SampleRequest::whereRaw('LEFT(no_request, 3) = ?', [$companyCode])
            ->whereRaw('SUBSTRING(no_request, 4, 2) = ?', [$year])
            ->orderByRaw('CAST(SUBSTRING(no_request, 8, 4) AS UNSIGNED) DESC')
            ->first();
        
        if ($lastRequest) {
            $lastNumber = (int) substr($lastRequest->no_request, 7, 4);
            $newNumber = $lastNumber + 1;
        } else {
            $newNumber = 1;
        }
        
        return sprintf('%s%s-S%04d', $companyCode, $year, $newNumber);
    }
    
    private function applyCompanyFilter($query, $user = null)
    {
        if (!$user) {
            $user = Auth::user();
        }
        
        $activeCompanyId = session('active_company_id');
        
        if (!$activeCompanyId) {
            $activeCompanyId = $user->getActiveCompanyId();
        }
        
        $isExcludedRole = $user->hasRole(['Super Admin', 'IT Raycorp']);
        $isMarketing = $user->hasRole('MARKETING');
        
        if ($activeCompanyId === 'all') {
            if (!$isExcludedRole) {
                $userCompanies = $user->companies()->get();
                $companyCodes = $userCompanies->pluck('code')->filter()->toArray();
                
                if (!empty($companyCodes)) {
                    $query->where(function($q) use ($companyCodes, $isMarketing) {
                        foreach ($companyCodes as $code) {
                            $q->orWhereRaw('LEFT(no_request, 3) = ?', [$code]);
                        }
                        
                        if (!$isMarketing) {
                            $q->orWhereRaw('LEFT(no_request, 3) = ?', ['RND']);
                        }
                    });
                }
            }
        } elseif ($activeCompanyId) {
            $company = \App\Models\Company::find($activeCompanyId);
            if ($company && $company->code) {
                $query->where(function($q) use ($company, $isMarketing) {
                    $q->whereRaw('LEFT(no_request, 3) = ?', [$company->code]);
                    
                    if (!$isMarketing) {
                        $q->orWhereRaw('LEFT(no_request, 3) = ?', ['RND']);
                    }
                });
            }
        }
        
        return $query;
    }
}