<?php

namespace App\Http\Controllers\Admin\RnD;

use App\Http\Controllers\Controller;
use App\Models\FormulaSpecification;
use App\Models\Formula;
use App\Models\PackagingType;
use App\Models\Employee;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Yajra\DataTables\Facades\DataTables;

class FormulaSpecificationController extends Controller
{
    private function checkRnDAccess()
    {
        $user = Auth::user();

        if (method_exists($user, 'hasRole') && $user->hasRole('Super Admin')) {
            return true;
        }

        if (!$user->employee || !$user->employee->division || $user->employee->division->code_div !== 'RND') {
            abort(403, 'Akses ditolak: Halaman ini khusus untuk divisi Research & Development.');
        }

        return true;
    }

    public function index(Request $request)
    {
        abort_unless(auth()->user()->can('view formula specifications'), 403);

        if ($request->ajax()) {
            $query = Formula::with([
                'customer', 'formulator', 'operator', 'specification.packagingType'
            ])->where('status', 'release')->orderBy('created_at', 'desc');

            if ($request->has('status_filter') && $request->status_filter !== 'all') {
                if ($request->status_filter === 'no_specification') {
                    $query->whereDoesntHave('specification');
                }
                else {
                    $query->whereHas('specification', function ($q) use ($request) {
                        $q->whereRaw('UPPER(status) = ?', [strtoupper($request->status_filter)]);
                    });
                }
            }

            return DataTables::of($query)
                ->addIndexColumn()
                ->addColumn('formula_info', function ($row) {
                $customer = $row->customer ? $row->customer->nama_customer : '-';
                return '<strong>' . $row->formula_no . '</strong><br>' .
                    '<small class="text-muted">' . $customer . '</small><br>' .
                    '<small class="text-info">' . $row->product_name . '</small>';
            })
                ->addColumn('team_info', function ($row) {
                $formulator = $row->formulator ? $row->formulator->name : '-';
                $operator = $row->operator ? $row->operator->name : '-';
                return '<strong>F:</strong> ' . $formulator . '<br>' .
                    '<strong>O:</strong> ' . $operator;
            })
                ->addColumn('specification_status', function ($row) {
                if ($row->specification) {
                    $spec = $row->specification;
                    return '<span class="badge ' . $spec->status_color . '">' . $spec->status_label . '</span><br>' .
                        '<small class="text-muted">Dev: ' . ($spec->dev_rnd_date ? $spec->dev_rnd_date->format('d/m/Y') : '-') . '</small>';
                }
                else {
                    return '<span class="badge badge-secondary">Belum Dikerjakan</span><br>' .
                        '<small class="text-muted">Perlu dibuat spesifikasi</small>';
                }
            })
                ->addColumn('physical_params', function ($row) {
                if ($row->specification) {
                    $spec = $row->specification;
                    $packagingName = $spec->packagingType ? $spec->packagingType->package_name : '-';
                    return '<strong>Warna:</strong> ' . ($spec->color ?: '-') . '<br>' .
                        '<strong>Bau:</strong> ' . ($spec->odor ?: '-') . '<br>' .
                        '<strong>Kemasan:</strong> ' . $packagingName . '<br>' .
                        '<strong>Homogenitas:</strong> ' . ($spec->homogeneity ?: '-');
                }
                else {
                    return '<span class="text-muted">Belum ada data</span>';
                }
            })
                ->addColumn('notes', function ($row) {
                if ($row->specification && $row->specification->note) {
                    $note = $row->specification->note;
                    $noteEscaped = e($note);
                    
                    if (strlen($note) > 100) {
                        $shortNote = e(substr($note, 0, 100));
                        return '<div class="note-container" style="max-width:100%; word-wrap:break-word; white-space:normal;">
                                    <div class="note-short">' . $shortNote . '...</div>
                                    <div class="note-full" style="display:none; word-wrap:break-word; white-space:pre-wrap;">' . nl2br($noteEscaped) . '</div>
                                    <a href="javascript:void(0)" class="read-more-link text-primary" style="font-size:11px; display:block; margin-top:5px;">Read More</a>
                                </div>';
                    }
                    return '<div style="word-wrap:break-word; white-space:pre-wrap;">' . nl2br($noteEscaped) . '</div>';
                }
                return '<span class="text-muted">-</span>';
            })
                ->addColumn('created_date', function ($row) {
                return $row->created_at ? $row->created_at->format('d/m/Y H:i') : '-';
            })
                ->addColumn('action', function ($row) {
                $actions = '<div class="btn-group">
                                    <button type="button" class="btn btn-primary btn-xs dropdown-toggle" data-toggle="dropdown">
                                        <i class="fa fa-cog"></i> Aksi <span class="caret"></span>
                                    </button>
                                    <ul class="dropdown-menu dropdown-menu-right">';

                if ($row->specification) {
                    if (auth()->user()->can('view formula specifications')) {
                        $actions .= '<li><a href="' . route('formula-specifications.show', $row->specification->id) . '"><i class="fa fa-eye"></i> Lihat Spesifikasi</a></li>';
                    }
                    if (auth()->user()->can('edit formula specifications')) {
                        $actions .= '<li><a href="' . route('formula-specifications.edit', $row->specification->id) . '"><i class="fa fa-edit"></i> Edit Spesifikasi</a></li>';
                    }
                    if (auth()->user()->can('delete formula specifications')) {
                        $actions .= '<li><a href="#" class="delete-specification" data-id="' . $row->specification->id . '"><i class="fa fa-trash text-danger"></i> Hapus Spesifikasi</a></li>';
                    }
                }
                else {
                    if (auth()->user()->can('create formula specifications')) {
                        $actions .= '<li><a href="' . route('formula-specifications.create', ['formula_id' => $row->id]) . '"><i class="fa fa-plus text-success"></i> Buat Spesifikasi</a></li>';
                    }
                }

                $actions .= '</ul></div>';

                if (!auth()->user()->can('view formula specifications') && !auth()->user()->can('edit formula specifications') && !auth()->user()->can('delete formula specifications') && !auth()->user()->can('create formula specifications')) {
                    $actions = '<span class="text-muted">Tidak ada aksi tersedia</span>';
                }

                return $actions;
            })
                ->filterColumn('formula_info', function ($query, $keyword) {
                    $query->where(function ($q) use ($keyword) {
                        $q->where('t_formula.formula_no', 'like', "%{$keyword}%")
                          ->orWhere('t_formula.product_name', 'like', "%{$keyword}%")
                          ->orWhereHas('customer', function ($cq) use ($keyword) {
                              $cq->where('nama_customer', 'like', "%{$keyword}%");
                          });
                    });
                })
                ->filterColumn('team_info', function ($query, $keyword) {
                    $query->where(function ($q) use ($keyword) {
                        $q->whereHas('formulator', function ($fq) use ($keyword) {
                            $fq->where('name', 'like', "%{$keyword}%");
                        })->orWhereHas('operator', function ($oq) use ($keyword) {
                            $oq->where('name', 'like', "%{$keyword}%");
                        });
                    });
                })
                ->filterColumn('specification_status', function ($query, $keyword) {
                    $query->whereHas('specification', function ($sq) use ($keyword) {
                        $sq->where('status', 'like', "%{$keyword}%");
                    });
                })
                ->filterColumn('notes', function ($query, $keyword) {
                    $query->whereHas('specification', function ($sq) use ($keyword) {
                        $sq->where('note', 'like', "%{$keyword}%");
                    });
                })
                ->filterColumn('created_date', function ($query, $keyword) {
                    $query->where('t_formula.created_at', 'like', "%{$keyword}%");
                })
                ->rawColumns(['formula_info', 'team_info', 'specification_status', 'physical_params', 'notes', 'action'])
                ->make(true);
        }

        $totalCount = Formula::where('status', 'release')->count();
        $statusOptions = FormulaSpecification::getStatusOptions();
        $statusCounts = $this->getStatusCountsData();

        $page = 'Spesifikasi Formulasi';
        return view('pages.admin.rnd.formula_specification.index', compact('page', 'statusCounts', 'totalCount', 'statusOptions'));
    }

    public function getStatusCounts()
    {
        abort_unless(auth()->user()->can('view formula specifications'), 403);

        $statusCounts = $this->getStatusCountsData();
        $totalCount = Formula::where('status', 'release')->count();

        return response()->json([
            'counts' => $statusCounts,
            'total' => $totalCount
        ]);
    }

    private function getStatusCountsData()
    {
        $counts = DB::table('t_formula')
            ->leftJoin('t_formula_specification', 't_formula.id', '=', 't_formula_specification.formula_id')
            ->where('t_formula.status', 'release')
            ->selectRaw("CASE WHEN t_formula_specification.id IS NULL THEN 'no_specification' ELSE LOWER(t_formula_specification.status) END as status_group")
            ->selectRaw('COUNT(*) as total')
            ->groupBy('status_group')
            ->pluck('total', 'status_group')
            ->toArray();

        $statusOptions = FormulaSpecification::getStatusOptions();
        foreach ($statusOptions as $code => $label) {
            $key = strtolower($code);
            if (!isset($counts[$key])) {
                $counts[$key] = 0;
            }
        }
        if (!isset($counts['no_specification'])) {
            $counts['no_specification'] = 0;
        }

        return $counts;
    }

    public function create(Request $request)
    {
        abort_unless(auth()->user()->can('create formula specifications'), 403);

        $page = 'Buat Spesifikasi Formulasi';

        if ($request->has('formula_id')) {
            $selectedFormula = Formula::with(['customer'])->where('status', 'release')->findOrFail($request->formula_id);
            $formulas = collect([$selectedFormula]);
            $existingSpecification = FormulaSpecification::where('formula_id', $request->formula_id)->first();
        }
        else {
            $formulas = collect();
            $existingSpecification = null;
        }

        $statusOptions = FormulaSpecification::getStatusOptions();
        $packagingTypes = PackagingType::where('type', 'Primary Master')->where('is_active', true)->orderBy('package_name')->get();
        $formTypes = form_types();

       $operators = Employee::whereHas('company', function ($q) {
            $q->where('nama', 'like', '%Lunaray%');
        })
        ->orderBy('name')
        ->get();
        
        return view('pages.admin.rnd.formula_specification.create', compact('page', 'formulas', 'statusOptions', 'existingSpecification', 'packagingTypes', 'operators', 'formTypes'));
    }

    public function store(Request $request)
    {
        abort_unless(auth()->user()->can('create formula specifications'), 403);

        try {
            $request->validate([
                'formula_id' => 'required|exists:t_formula,id',
                'dev_rnd_date' => 'required|date',
                'color' => 'nullable|string|max:255',
                'form_types' => 'nullable|string|max:255',
                'odor' => 'nullable|string|max:255',
                'packaging_type_id' => 'nullable|exists:m_packaging_type,id',
                'homogeneity' => 'nullable|string|max:255',
                'ph_standard' => 'nullable|string|max:255',
                'ph_result' => 'nullable|string|max:255',
                'viscosity_standard_rotor' => 'nullable|string|max:255',
                'viscosity_result_rotor' => 'nullable|string|max:255',
                'revs_standard' => 'nullable|string|max:255',
                'revs_result' => 'nullable|string|max:255',
                'viscosity_time_standard' => 'nullable|string|max:255',
                'viscosity_time_result' => 'nullable|string|max:255',
                'angle_standard' => 'nullable|string|max:255',
                'angle_result' => 'nullable|string|max:255',
                'range_standard' => 'nullable|string|max:255',
                'range_result' => 'nullable|string|max:255',
                'density_standard' => 'nullable|string|max:255',
                'density_result' => 'nullable|string|max:255',
                'status' => 'required|string',
                'note' => 'nullable|string',
                'operator_id' => 'nullable|exists:m_employee,id',
                'expired' => 'nullable|integer|min:0'
            ]);

            DB::beginTransaction();

            $formula = Formula::findOrFail($request->formula_id);
            if ($request->has('operator_id')) {
                $formula->update(['operator_id' => $request->operator_id]);
            }

            $existingSpec = FormulaSpecification::where('formula_id', $request->formula_id)->first();

            if ($existingSpec) {
                $existingSpec->update($request->all());
                $specification = $existingSpec;
                $message = 'Spesifikasi formulasi berhasil diperbarui.';
            }
            else {
                $specification = FormulaSpecification::create($request->all());
                $message = 'Spesifikasi formulasi berhasil dibuat.';
            }

            DB::commit();

            if ($request->ajax()) {
                return response()->json([
                    'success' => true,
                    'message' => $message,
                    'specification_id' => $specification->id
                ]);
            }

            return redirect()->route('formula-specifications.index')->with('success', $message);

        }
        catch (\Illuminate\Validation\ValidationException $e) {
            if ($request->ajax()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Data tidak valid.',
                    'errors' => $e->errors()
                ], 422);
            }
            return back()->withErrors($e->errors())->withInput();
        }
        catch (\Exception $e) {
            DB::rollback();
            if ($request->ajax()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Terjadi kesalahan: ' . $e->getMessage()
                ], 500);
            }
            return back()->with('error', 'Terjadi kesalahan: ' . $e->getMessage())->withInput();
        }
    }

    public function show($id)
    {
        abort_unless(auth()->user()->can('view formula specifications'), 403);

        $specification = FormulaSpecification::with(['formula.customer', 'formula.formulator', 'formula.operator', 'packagingType'])->findOrFail($id);

        $page = 'Detail Spesifikasi Formulasi';
        return view('pages.admin.rnd.formula_specification.show', compact('page', 'specification'));
    }

    public function edit($id)
    {
        abort_unless(auth()->user()->can('edit formula specifications'), 403);

        $specification = FormulaSpecification::with(['formula.customer', 'formula.formulator', 'formula.operator'])->findOrFail($id);
        
        // Load all released formulas for dropdown
        $formulas = Formula::with(['customer'])
            ->where('status', 'release')
            ->orderBy('formula_no', 'desc')
            ->get();
            
        $statusOptions = FormulaSpecification::getStatusOptions();
        $packagingTypes = PackagingType::where('type', 'Primary Master')->where('is_active', true)->orderBy('package_name')->get();
        $formTypes = form_types();
        $operators = Employee::whereHas('division', function ($q) {
            $q->where('code_div', 'RND');
        })->whereHas('company', function ($q) {
            $q->where('nama', 'like', '%Lunaray%');
        })->orderBy('name')->get();

        $page = 'Edit Spesifikasi Formulasi';
        return view('pages.admin.rnd.formula_specification.edit', compact('page', 'specification', 'formulas', 'statusOptions', 'packagingTypes', 'operators', 'formTypes'));
    }

    public function update(Request $request, $id)
    {
        abort_unless(auth()->user()->can('edit formula specifications'), 403);

        try {
            $specification = FormulaSpecification::findOrFail($id);

            $request->validate([
                'formula_id' => 'required|exists:t_formula,id',
                'dev_rnd_date' => 'required|date',
                'color' => 'nullable|string|max:255',
                'form_types' => 'nullable|string|max:255',
                'odor' => 'nullable|string|max:255',
                'packaging_type_id' => 'nullable|exists:m_packaging_type,id',
                'homogeneity' => 'nullable|string|max:255',
                'ph_standard' => 'nullable|string|max:255',
                'ph_result' => 'nullable|string|max:255',
                'viscosity_standard_rotor' => 'nullable|string|max:255',
                'viscosity_result_rotor' => 'nullable|string|max:255',
                'revs_standard' => 'nullable|string|max:255',
                'revs_result' => 'nullable|string|max:255',
                'viscosity_time_standard' => 'nullable|string|max:255',
                'viscosity_time_result' => 'nullable|string|max:255',
                'angle_standard' => 'nullable|string|max:255',
                'angle_result' => 'nullable|string|max:255',
                'range_standard' => 'nullable|string|max:255',
                'range_result' => 'nullable|string|max:255',
                'density_standard' => 'nullable|string|max:255',
                'density_result' => 'nullable|string|max:255',
                'status' => 'required|string',
                'note' => 'nullable|string',
                'operator_id' => 'nullable|exists:m_employee,id',
                'expired' => 'nullable|integer|min:0'
            ]);

            DB::beginTransaction();

            $formula = Formula::findOrFail($request->formula_id);
            if ($request->has('operator_id')) {
                $formula->update(['operator_id' => $request->operator_id]);
            }

            $specification->update($request->all());

            DB::commit();

            if ($request->ajax()) {
                return response()->json([
                    'success' => true,
                    'message' => 'Spesifikasi formulasi berhasil diperbarui.',
                    'specification_id' => $specification->id
                ]);
            }

            return redirect()->route('formula-specifications.index')->with('success', 'Spesifikasi formulasi berhasil diperbarui.');

        }
        catch (\Illuminate\Validation\ValidationException $e) {
            if ($request->ajax()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Data tidak valid.',
                    'errors' => $e->errors()
                ], 422);
            }
            return back()->withErrors($e->errors())->withInput();
        }
        catch (\Exception $e) {
            DB::rollback();
            if ($request->ajax()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Terjadi kesalahan: ' . $e->getMessage()
                ], 500);
            }
            return back()->with('error', 'Terjadi kesalahan: ' . $e->getMessage())->withInput();
        }
    }

    public function getSpecificationByFormula(Request $request)
    {
        abort_unless(auth()->user()->can('view formula specifications'), 403);

        $formulaId = $request->get('formula_id');

        if (!$formulaId) {
            return response()->json(['success' => false, 'message' => 'Formula ID is required']);
        }

        $specification = FormulaSpecification::where('formula_id', $formulaId)->first();
        $formula = Formula::with(['formulator', 'sales', 'operator', 'customer'])->findOrFail($formulaId);

        if ($specification) {
            return response()->json([
                'success' => true,
                'specification' => $specification,
                'formula' => $formula
            ]);
        }

        return response()->json([
            'success' => false,
            'message' => 'No specification found for this formula',
            'formula' => $formula
        ]);
    }

    public function searchFormulas(Request $request)
    {
        abort_unless(auth()->user()->can('view formula specifications'), 403);

        $search = $request->get('q');

        $formulas = Formula::with(['customer'])
            ->where('status', 'release')
            ->where(function ($q) use ($search) {
            $q->where('formula_no', 'like', "%$search%")
                ->orWhere('product_name', 'like', "%$search%")
                ->orWhereHas('customer', function ($query) use ($search) {
                $query->where('nama_customer', 'like', "%$search%");
            }
            );
        })
            ->limit(20)
            ->get();

        $results = $formulas->map(function ($formula) {
            $customerName = $formula->customer ? $formula->customer->full_name : '-';
            return [
            'id' => $formula->id,
            'text' => $formula->formula_no . ' - ' . $formula->product_name . ' (' . $customerName . ')'
            ];
        });

        return response()->json(['results' => $results]);
    }

    public function destroy($id)
    {
        abort_unless(auth()->user()->can('delete formula specifications'), 403);

        $specification = FormulaSpecification::findOrFail($id);
        $specification->delete();

        return response()->json(['message' => 'Spesifikasi formulasi berhasil dihapus']);
    }
}