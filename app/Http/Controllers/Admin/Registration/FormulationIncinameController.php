<?php

namespace App\Http\Controllers\Admin\Registration;

use App\Http\Controllers\Controller;
use App\Models\Formula;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Yajra\DataTables\Facades\DataTables;

class FormulationIncinameController extends Controller
{
    public function index(Request $request)
    {
        if ($request->ajax()) {
            $query = Formula::query()
                ->select('t_formula.*')
                ->with(['customer'])
                ->whereHas('purchaseOrderItems.purchaseOrder', function($q) {
                    $q->whereHas('category', function($cat) {
                        $cat->where('code', 'LEGAL');
                    })
                    ->whereHas('statusOrder', function($status) {
                        $status->where('code', '!=', 'DRAFT_SO');
                    });
                })
                ->orderBy('t_formula.id', 'desc');

            return DataTables::of($query)
                ->addIndexColumn()
                ->filter(function ($query) use ($request) {
                    if ($request->has('search') && $request->search['value'] != '') {
                        $searchValue = $request->search['value'];
                        
                        $query->where(function($q) use ($searchValue) {
                            $q->where('formula_no', 'like', "%{$searchValue}%")
                              ->orWhere('product_name', 'like', "%{$searchValue}%");
                        });
                    }
                })
                ->addColumn('formula_info', function($row) {
                    $html = '<div style="line-height: 1.8;">';
                    $html .= '<strong class="text-primary">' . $row->formula_no . '</strong><br>';
                    $html .= '<small>' . ($row->product_name ?? '-') . '</small>';
                    
                    if ($row->customer) {
                        $html .= '<br><small class="text-muted"><i class="fa fa-building"></i> Customer: ' . $row->customer->full_name . '</small>';
                    }
                    
                    $bpomProduct = DB::table('t_bpom_product')
                        ->join('t_bpom', 't_bpom_product.bpom_id', '=', 't_bpom.id')
                        ->join('m_brand', 't_bpom.brand_id', '=', 'm_brand.id')
                        ->where('t_bpom_product.formula_id', $row->id)
                        ->select('t_bpom_product.product_name', 'm_brand.brand_name')
                        ->first();
                    
                    if ($bpomProduct) {
                        $brandName = $bpomProduct->brand_name;
                        $fullBpomName = $brandName . ' ' . $bpomProduct->product_name;
                        
                        $html .= '<br><small class="text-muted"><i class="fa fa-tag"></i> Brand: ' . $brandName . '</small>';
                        $html .= '<br><small class="text-success"><i class="fa fa-file-text-o"></i> Penamaan: ' . $fullBpomName . '</small>';
                    } else {
                        $html .= '<br><small class="text-danger"><i class="fa fa-exclamation-circle"></i> Penamaan: Belum ada data penamaan</small>';
                    }
                    
                    $html .= '</div>';
                    return $html;
                })
                ->addColumn('status_info', function($row) {
                    $item = $row->purchaseOrderItems()
                        ->whereHas('purchaseOrder', function($q) {
                            $q->whereHas('category', function($cat) {
                                $cat->where('code', 'LEGAL');
                            });
                        })
                        ->with('statusNotifAttribute')
                        ->first();
                    
                    $html = '';
                    
                    if (!$item || empty($item->status_notif)) {
                        $html .= '<span class="badge badge-warning">Belum Diproses</span>';
                    } elseif ($item->statusNotifAttribute) {
                        $statusName = $item->statusNotifAttribute->name;
                        $statusCode = $item->statusNotifAttribute->code;
                        
                        $badgeClass = 'badge-secondary';
                        switch($statusCode) {
                            case 'SUBMITTED_REG':
                                $badgeClass = 'badge-info';
                                break;
                            case 'APPROVED_REG':
                                $badgeClass = 'badge-success';
                                break;
                            case 'REJECTED_REG':
                                $badgeClass = 'badge-danger';
                                break;
                            case 'REFORMULATION_REG':
                                $badgeClass = 'badge-warning';
                                break;
                            case 'INCINAME_REG':
                                $badgeClass = 'badge-primary';
                                break;
                            case 'PENDING_REG':
                                $badgeClass = 'badge-default';
                                break;
                        }
                        
                        $html .= '<span class="badge ' . $badgeClass . '">' . $statusName . '</span>';
                    } else {
                        $html .= '<span class="badge badge-warning">Belum Diproses</span>';
                    }
                    
                    return $html;
                })
                ->addColumn('action', function($row) {
                    $html = '<a href="' . route('registration.formulation-inciname.show', $row->id) . '" class="btn btn-primary btn-xs">
                                <i class="fa fa-edit"></i> Update Inciname
                              </a>';
                    
                    return $html;
                })
                ->rawColumns(['formula_info', 'status_info', 'action'])
                ->make(true);
        }

        $page = 'Formulasi Inciname';
        return view('pages.admin.registration.formulation_inciname.index', compact('page'));
    }

    public function show($id)
    {
        $formula = Formula::with([
            'customer', 
            'purchaseOrderItems.purchaseOrder',
            'details.ingredientMaster.inciMaps.ingredientFunction',  // Eager load inciMaps
            'details.supplier',
            'details.function'
        ])->findOrFail($id);

        $bpomData = null;
        $bpomProduct = $formula->bpomProducts()
            ->with([
                'bpom.brand',
                'nettos.uom',
                'packagingTypes'
            ])
            ->first();
        
        if ($bpomProduct) {
            $nettos = $bpomProduct->nettos->map(function($netto) {
                $value = $netto->netto_value == floor($netto->netto_value) 
                    ? number_format($netto->netto_value, 0) 
                    : number_format($netto->netto_value, 2);
                return $value . ' ' . ($netto->uom->symbol ?? '');
            })->implode(', ');
            
            $packagingPrimer = '-';
            if ($bpomProduct->packagingTypes && $bpomProduct->packagingTypes->count() > 0) {
                $packagingPrimer = $bpomProduct->packagingTypes->pluck('package_name')->implode(', ');
            }
            
            $bpomData = [
                'brand_name' => $bpomProduct->bpom->brand->brand_name ?? '-',
                'product_name' => $bpomProduct->product_name,
                'product_form' => $bpomProduct->product_form ?? '-',
                'product_color' => $bpomProduct->product_color ?? '-',
                'nettos' => $nettos ?: '-',
                'packaging_primer' => $packagingPrimer,
            ];
        }

        $ingredients = $formula->details->map(function($detail, $index) {
            $ingredient = $detail->ingredientMaster;
            
            // Get inciname list if ingredient has inciMaps
            $incinameList = [];
            $hasInciname = false;
            
            if ($ingredient && $ingredient->inciMaps && $ingredient->inciMaps->count() > 0) {
                $hasInciname = true;
                foreach ($ingredient->inciMaps as $inciMap) {
                    $incinameList[] = [
                        'inci_name' => $inciMap->inci_name,
                        'percentage_breakdown' => $inciMap->percentage_breakdown,
                        'function_name' => $inciMap->ingredientFunction ? $inciMap->ingredientFunction->function_name : '-'
                    ];
                }
            }
            
            return [
                'no' => $index + 1,
                'fase' => $detail->phase ?? '-',
                'ingredient_name' => $ingredient ? $ingredient->name : '-',
                'supplier' => $detail->supplier ? $detail->supplier->full_name : '-',
                'function' => $detail->function ? $detail->function->function_name : '-',
                'percentage' => $detail->percentage,
                'inciname_list' => $incinameList,
                'has_inciname' => $hasInciname
            ];
        });

        $page = 'Detail Formulasi - ' . $formula->formula_no;
        return view('pages.admin.registration.formulation_inciname.show', compact('page', 'formula', 'bpomData', 'ingredients'));
    }
}
