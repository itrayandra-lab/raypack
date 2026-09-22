<?php

namespace App\Http\Controllers\Admin\Marketing;

use App\Http\Controllers\Controller;
use App\Models\IngredientsTechnical;
use App\Models\Product;
use Illuminate\Http\Request;
use Yajra\DataTables\Facades\DataTables;

class HalalController extends Controller
{
    public function index()
    {
        if (!auth()->user()->can('view halal')) {
            abort(403, 'Anda tidak memiliki izin untuk mengakses halaman ini.');
        }

        $page = 'Halal Produk & BB';
        return view('pages.admin.marketing.halal.index', compact('page'));
    }

    public function dataProducts(Request $request)
    {
        if (!$request->ajax()) {
            abort(403);
        }

        $products = Product::with(['brand', 'formulation.bpomProducts'])
            ->select('m_products.*')
            ->orderByDesc('id');

        if ($request->status === 'sudah') {
            $products->whereNotNull('no_halal')->where('no_halal', '!=', '');
        } elseif ($request->status === 'belum') {
            $products->where(function ($q) {
                $q->whereNull('no_halal')->orWhere('no_halal', '');
            });
        }

        return DataTables::of($products)
            ->addIndexColumn()
            ->addColumn('product', function ($row) {
                $displayName = $row->name;
                if (!$displayName) {
                    $bpomProduct = $row->formulation?->bpomProducts->first();
                    $displayName = $bpomProduct?->product_name;
                }
                $brand = $row->brand?->brand_name;
                if ($brand) {
                    $brand = e($brand) . ($row->brand->brand_code ? ' (' . e($row->brand->brand_code) . ')' : '');
                    return '<strong>' . e($displayName ?? '-') . '</strong><br><small class="text-muted"><i class="fa fa-tags"></i> ' . $brand . '</small>';
                }
                return '<strong>' . e($displayName ?? '-') . '</strong>';
            })
            ->addColumn('no_halal', function ($row) {
                return $row->no_halal ? '<strong>' . e($row->no_halal) . '</strong>' : '-';
            })
            ->addColumn('status_halal', function ($row) {
                if (!empty($row->no_halal)) {
                    return '<span class="label label-success">Sudah</span>';
                }
                return '<span class="label label-danger">Belum</span>';
            })
            ->addColumn('masa_berlaku', function ($row) {
                $start = optional($row->halal_start_date)->format('d/m/Y');
                $end = optional($row->halal_end_date)->format('d/m/Y');
                if (!$start && !$end) {
                    return '-';
                }
                return ($start ?? '-') . ' s/d ' . ($end ?? '-');
            })
            ->addColumn('file', function ($row) {
                if (!$row->halal_attachment) {
                    return '-';
                }
                return '<a href="' . asset('storage/' . $row->halal_attachment) . '" target="_blank" class="btn btn-xs btn-primary"><i class="fa fa-paperclip"></i> Lihat</a>';
            })
            ->rawColumns(['product', 'no_halal', 'status_halal', 'file'])
            ->make(true);
    }

    public function dataIngredients(Request $request)
    {
        if (!$request->ajax()) {
            abort(403);
        }

        $ingredients = IngredientsTechnical::with('ingredientMaster.functions')
            ->select('m_ingredients_technical.*')
            ->orderBy('ingredient_name');

        if ($request->status === 'sudah') {
            $ingredients->where('halal_status', 'Halal');
        } elseif ($request->status === 'belum') {
            $ingredients->where('halal_status', '!=', 'Halal');
        }

        return DataTables::of($ingredients)
            ->addIndexColumn()
            ->addColumn('ingredient', function ($row) {
                $funcs = $row->ingredientMaster?->functions->pluck('function_name')->unique();
                $html = '<strong>' . e($row->ingredient_name) . '</strong>';
                if ($funcs && $funcs->isNotEmpty()) {
                    $html .= '<br><small class="text-muted"><i class="fa fa-flask"></i> ' . e($funcs->implode(', ')) . '</small>';
                }
                return $html;
            })
            ->addColumn('status_halal', function ($row) {
                if ($row->halal_status === 'Halal') {
                    return '<span class="label label-success">Sudah</span>';
                }
                return '<span class="label label-danger">Belum</span>';
            })
            ->addColumn('no_halal', function ($row) {
                return $row->halal_certificate_number ? '<strong>' . e($row->halal_certificate_number) . '</strong>' : '-';
            })
            ->addColumn('masa_berlaku', function ($row) {
                $start = optional($row->halal_certificate_start_date)->format('d/m/Y');
                $end = optional($row->halal_certificate_expired_date)->format('d/m/Y');
                if (!$start && !$end) {
                    return '-';
                }
                return ($start ?? '-') . ' s/d ' . ($end ?? '-');
            })
            ->addColumn('file', function ($row) {
                if (!$row->halal_certificate_file_path) {
                    return '-';
                }
                return '<a href="' . asset('storage/' . $row->halal_certificate_file_path) . '" target="_blank" class="btn btn-xs btn-primary"><i class="fa fa-paperclip"></i> Lihat</a>';
            })
            ->filterColumn('ingredient', function ($query, $keyword) {
                $query->where('ingredient_name', 'like', "%{$keyword}%")
                    ->orWhereHas('ingredientMaster.functions', function ($q) use ($keyword) {
                        $q->where('function_name', 'like', "%{$keyword}%");
                    });
            })
            ->filterColumn('no_halal', function ($query, $keyword) {
                $query->where('halal_certificate_number', 'like', "%{$keyword}%");
            })
            ->rawColumns(['ingredient', 'status_halal', 'no_halal', 'file'])
            ->make(true);
    }
}