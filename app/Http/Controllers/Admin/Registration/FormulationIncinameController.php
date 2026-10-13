<?php

namespace App\Http\Controllers\Admin\Registration;

use App\Fpdf\FormulationIncinamePrintFpdf;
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
                ->with(['customer', 'purchaseOrderItems.product.brand', 'purchaseOrderItems.purchaseOrder.creator' => function($q) {
                    $q->select('id', 'name');
                }, 'purchaseOrderItems' => function($q) {
                    $q->orderBy('id')->limit(1);
                }])
                ->leftJoin('m_customer', 'm_customer.id', '=', 't_formula.customer_id')
                ->whereHas('purchaseOrderItems.purchaseOrder', function($q) {
                    $q->whereHas('category', function($cat) {
                        $cat->whereIn('code', ['LEGAL', 'HKI', 'ADMIN', 'UJI', 'HALAL', 'REG']);
                    })
                    ->whereHas('statusOrder', function($status) {
                        $status->where('code', '!=', 'DRAFT_PO');
                    });
                })
                ->orderBy('t_formula.id', 'desc');

            return DataTables::of($query)
                ->addIndexColumn()
                ->filter(function ($query) use ($request) {
                    if ($request->has('search') && $request->search['value'] != '') {
                        $searchValue = $request->search['value'];

                        $query->where(function($q) use ($searchValue) {
                            $q->where('t_formula.formula_no', 'like', "%{$searchValue}%")
                              ->orWhere('t_formula.product_name', 'like', "%{$searchValue}%")
                              ->orWhere('m_customer.nama_customer', 'like', "%{$searchValue}%")
                              ->orWhereExists(function($sub) use ($searchValue) {
                                  $sub->select(\DB::raw(1))
                                      ->from('t_bpom_product')
                                      ->join('t_bpom', 't_bpom.id', '=', 't_bpom_product.bpom_id')
                                      ->join('m_brand', 'm_brand.id', '=', 't_bpom.brand_id')
                                      ->whereColumn('t_bpom_product.formula_id', 't_formula.id')
                                      ->where(function($b) use ($searchValue) {
                                          $b->where('m_brand.brand_name', 'like', "%{$searchValue}%")
                                            ->orWhere('t_bpom_product.product_name', 'like', "%{$searchValue}%");
                                      });
                              });
                        });
                    }
                })
                ->addColumn('formula_info', function($row) {
                    $html = '<div style="line-height: 1.8;">';
                    $html .= '<strong class="text-primary">' . $row->formula_no . '</strong><br>';
                    $html .= '<small>' . ($row->product_name ?? '-') . '</small>';

                    if ($row->customer) {
                        $html .= '<br><small class="text-muted"><i class="fa fa-building"></i> ' . $row->customer->full_name . '</small>';
                    }

                    $bpomProduct = DB::table('t_bpom_product')
                        ->join('t_bpom', 't_bpom_product.bpom_id', '=', 't_bpom.id')
                        ->join('m_brand', 't_bpom.brand_id', '=', 'm_brand.id')
                        ->where('t_bpom_product.formula_id', $row->id)
                        ->select('t_bpom_product.product_name', 'm_brand.brand_name')
                        ->first();

                    if ($bpomProduct) {
                        $html .= '<br><small class="text-muted"><i class="fa fa-tag"></i> ' . $bpomProduct->brand_name . '</small>';
                    }

                    $html .= '</div>';
                    return $html;
                })
                ->addColumn('nama_rnd', function($row) {
                    return '<small>' . ($row->product_name ?? '-') . '</small>';
                })
                ->addColumn('nama_produk', function($row) {
                    $item = $row->purchaseOrderItems->first();
                    if (!$item) return '<small class="text-muted">-</small>';

                    $prodDisplay = '';
                    if ($item->product) {
                        $prodDisplay = strtoupper($item->product->brand->brand_name ?? '') . ' ' . ($item->product->name ?? '-');
                        if ($item->description) {
                            $prodDisplay = $item->description . ' - ' . $prodDisplay;
                        }
                    } elseif ($item->description) {
                        $prodDisplay = $item->description;
                    }
                    if (!$prodDisplay) $prodDisplay = '-';

                    // Tambah PO Tanggal dan Dibuat Oleh
                    $extra = '';
                    $po = $item->purchaseOrder;
                    if ($po) {
                        $poDate = $po->po_date ? \Carbon\Carbon::parse($po->po_date)->translatedFormat('d M Y') : '-';
                        $creatorName = $po->creator?->name ?? '-';
                        $extra = '<br><small class="text-muted">PO Tanggal : ' . $poDate . '</small><br><small class="text-muted">Dibuat Oleh : ' . $creatorName . '</small>';
                    }

                    return '<small>' . $prodDisplay . $extra . '</small>';
                })
                ->addColumn('penamaan_bpom', function($row) {
                    $bpomProduct = DB::table('t_bpom_product')
                        ->join('t_bpom', 't_bpom_product.bpom_id', '=', 't_bpom.id')
                        ->join('m_brand', 't_bpom.brand_id', '=', 'm_brand.id')
                        ->where('t_bpom_product.formula_id', $row->id)
                        ->select('t_bpom_product.product_name', 'm_brand.brand_name')
                        ->first();

                    if ($bpomProduct) {
                        $bpomName = $bpomProduct->product_name;
                        if (strpos($bpomName, $bpomProduct->brand_name) !== 0) {
                            $bpomName = $bpomProduct->brand_name . ' ' . $bpomName;
                        }
                        return '<small class="text-success">' . $bpomName . '</small>';
                    }
                    return '<small class="text-danger"><i class="fa fa-exclamation-circle"></i> Belum ada data</small>';
                })
                ->addColumn('status_info', function($row) {
                    $item = $row->purchaseOrderItems()
                        ->whereHas('purchaseOrder', function($q) {
                            $q->whereHas('category', function($cat) {
                                $cat->whereIn('code', ['LEGAL', 'HKI', 'ADMIN', 'UJI', 'HALAL', 'REG']);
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
                                <i class="fa fa-list"></i> Inciname
                              </a>';
                    
                    return $html;
                })
                ->filterColumn('formula_info', function($query, $keyword) {
                    $query->where(function($q) use ($keyword) {
                        $q->where('t_formula.formula_no', 'like', "%{$keyword}%")
                          ->orWhere('t_formula.product_name', 'like', "%{$keyword}%")
                          ->orWhere('m_customer.nama_customer', 'like', "%{$keyword}%");
                    });
                })
                ->filterColumn('nama_rnd', function($query, $keyword) {$query->where(function($q) use ($keyword) { $q->where('t_formula.product_name', 'like', "%{$keyword}%"); });})
                ->filterColumn('penamaan_bpom', function($query, $keyword) {
                    $query->where(function($q) use ($keyword) {
                        $q->whereExists(function($sub) use ($keyword) {
                            $sub->select(\DB::raw(1))
                                ->from('t_bpom_product')
                                ->join('t_bpom', 't_bpom.id', '=', 't_bpom_product.bpom_id')
                                ->join('m_brand', 'm_brand.id', '=', 't_bpom.brand_id')
                                ->whereColumn('t_bpom_product.formula_id', 't_formula.id')
                                ->where(function($b) use ($keyword) {
                                    $b->where('m_brand.brand_name', 'like', "%{$keyword}%")
                                      ->orWhere('t_bpom_product.product_name', 'like', "%{$keyword}%");
                                });
                        });
                    });
                })
                ->rawColumns(['formula_info', 'nama_produk', 'penamaan_bpom', 'status_info', 'action'])
                ->make(true);
        }

        $page = 'Formulasi Inciname';
        return view('pages.admin.registration.formulation_inciname.index', compact('page'));
    }

    public function show(Request $request, $id)
    {
        $type = $request->query('type', 'rnd'); // 'rnd' or 'regist'

        $formula = Formula::with([
            'customer', 
            'purchaseOrderItems.product.brand',
            'purchaseOrderItems.purchaseOrder.creator',
            'details.ingredientMaster.inciMaps.ingredientFunction', 
            'details.supplier',
            'details.function'
        ])->findOrFail($id);

        $poItem = $formula->purchaseOrderItems->first();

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

        // Flatten & sort untuk mode registrasi
        if ($type === 'regist') {
            $flatRows = [];
            foreach ($ingredients as $ingredient) {
                if (!$ingredient['has_inciname'] || count($ingredient['inciname_list']) === 0) continue;
                foreach ($ingredient['inciname_list'] as $inci) {
                    $conversion = ((float)$ingredient['percentage'] / 100) * (float)$inci['percentage_breakdown'];
                    $flatRows[] = [
                        'no'               => 0,
                        'fase'             => $ingredient['fase'],
                        'ingredient_name'  => $ingredient['ingredient_name'],
                        'supplier'         => $ingredient['supplier'],
                        'function'         => $ingredient['function'],
                        'percentage'       => $ingredient['percentage'],
                        'inciname_list'    => [['inci_name' => $inci['inci_name'], 'percentage_breakdown' => $inci['percentage_breakdown'], 'function_name' => $inci['function_name']]],
                        'has_inciname'     => true,
                        '_conversion'      => $conversion,
                        '_inci_name'       => $inci['inci_name'],
                    ];
                }
            }
            usort($flatRows, function($a, $b) {
                if ($b['_conversion'] != $a['_conversion']) {
                    return $b['_conversion'] <=> $a['_conversion'];
                }
                return strcmp($a['_inci_name'], $b['_inci_name']);
            });
            $no = 1;
            $ingredients = collect($flatRows)->map(function($row) use (&$no) {
                $row['no'] = $no++;
                return $row;
            });
        }

        $page = 'Detail Formulasi - ' . $formula->formula_no;
        return view('pages.admin.registration.formulation_inciname.show', compact('page', 'formula', 'bpomData', 'ingredients', 'type', 'poItem'));
    }

    public function searchFormula(Request $request)
    {
        $search = $request->get('q', '');
        $page = $request->get('page', 1);
        $perPage = 10;

        $query = Formula::where(function($q) use ($search) {
                $q->where('formula_no', 'like', "%{$search}%")
                  ->orWhere('product_name', 'like', "%{$search}%");
            })
            ->orderBy('created_at', 'desc');

        $total = $query->count();
        $formulas = $query->skip(($page - 1) * $perPage)->take($perPage)->get();

        return response()->json([
            'results' => $formulas->map(fn($f) => [
                'id' => $f->id,
                'text' => $f->formula_no . ' — ' . ($f->product_name ?: '-'),
            ]),
            'pagination' => ['more' => ($page * $perPage) < $total],
        ]);
    }

    public function simulasi(Request $request, $id = null)
    {
        // If no ID and no formula_id query → show form
        if (!$id && !$request->has('formula_id')) {
            $page = 'Cek Inciname Manual';
            return view('pages.admin.registration.formulation_inciname.simulasi', compact('page'));
        }

        // If no ID but formula_id provided → redirect
        if (!$id && $request->has('formula_id')) {
            return redirect()->route('registration.formulation-inciname.simulasi.show', $request->formula_id);
        }

        $formula = Formula::with([
            'customer',
            'purchaseOrderItems.product.brand',
            'purchaseOrderItems.purchaseOrder',
            'details.ingredientMaster.inciMaps.ingredientFunction',
            'details.supplier',
            'details.function'
        ])->findOrFail($id);

        $poItem = $formula->purchaseOrderItems->first();

        $bpomProduct = $formula->bpomProducts()
            ->with(['bpom.brand'])
            ->first();

        $bpomData = null;
        if ($bpomProduct) {
            $bpomData = [
                'brand_name'   => $bpomProduct->bpom->brand->brand_name ?? '-',
                'product_name' => $bpomProduct->product_name,
            ];
        }

        $ingredients = $formula->details->map(function($detail, $index) {
            $ingredient = $detail->ingredientMaster;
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

        $flatRows = [];
        foreach ($ingredients as $ingredient) {
            if (!$ingredient['has_inciname'] || count($ingredient['inciname_list']) === 0) continue;
            foreach ($ingredient['inciname_list'] as $inci) {
                $conversion = ((float)$ingredient['percentage'] / 100) * (float)$inci['percentage_breakdown'];
                $flatRows[] = [
                    'ingredient_name' => $ingredient['ingredient_name'],
                    'inci_name'       => $inci['inci_name'],
                    'function_name'   => $inci['function_name'],
                    'supplier'        => $ingredient['supplier'],
                    'conversion'      => $conversion,
                ];
            }
        }
        usort($flatRows, function ($a, $b) {
            if ($b['conversion'] != $a['conversion']) {
                return $b['conversion'] <=> $a['conversion'];
            }
            return strcmp($a['inci_name'], $b['inci_name']);
        });

        $type = $request->query('type', 'rnd');

        $page = 'Cek Inciname Manual - ' . $formula->formula_no;
        return view('pages.admin.registration.formulation_inciname.simulasi', compact('page', 'formula', 'bpomData', 'ingredients', 'flatRows', 'poItem', 'type'));
    }

    public function simulasiData($id)
    {
        $formula = Formula::with([
            'customer',
            'purchaseOrderItems.product.brand',
            'purchaseOrderItems.purchaseOrder',
            'details.ingredientMaster.inciMaps.ingredientFunction',
            'details.supplier',
            'details.function'
        ])->findOrFail($id);

        $bpomProduct = $formula->bpomProducts()->with(['bpom.brand'])->first();
        $bpomData = null;
        if ($bpomProduct) {
            $bpomData = [
                'brand_name'   => $bpomProduct->bpom->brand->brand_name ?? '-',
                'product_name' => $bpomProduct->product_name,
            ];
        }

        $ingredients = $formula->details->map(function($detail) {
            $ingredient = $detail->ingredientMaster;
            $incinameList = [];
            $hasInciname = false;
            if ($ingredient && $ingredient->inciMaps && $ingredient->inciMaps->count() > 0) {
                $hasInciname = true;
                foreach ($ingredient->inciMaps as $inciMap) {
                    $incinameList[] = [
                        'inci_name' => $inciMap->inci_name,
                        'percentage_breakdown' => (float)$inciMap->percentage_breakdown,
                        'function_name' => $inciMap->ingredientFunction ? $inciMap->ingredientFunction->function_name : '-'
                    ];
                }
            }
            return [
                'fase' => $detail->phase ?? '-',
                'ingredient_name' => $ingredient ? $ingredient->name : '-',
                'supplier' => $detail->supplier ? $detail->supplier->full_name : '-',
                'function' => $detail->function ? $detail->function->function_name : '-',
                'percentage' => (float)$detail->percentage,
                'inciname_list' => $incinameList,
                'has_inciname' => $hasInciname
            ];
        })->values();

        $flatRows = [];
        foreach ($ingredients as $ingredient) {
            if (!$ingredient['has_inciname'] || count($ingredient['inciname_list']) === 0) continue;
            foreach ($ingredient['inciname_list'] as $inci) {
                $conversion = ($ingredient['percentage'] / 100) * $inci['percentage_breakdown'];
                $flatRows[] = [
                    'ingredient_name' => $ingredient['ingredient_name'],
                    'inci_name'       => $inci['inci_name'],
                    'function_name'   => $inci['function_name'],
                    'conversion'      => round($conversion, 12),
                ];
            }
        }
        usort($flatRows, function ($a, $b) {
            if ($b['conversion'] != $a['conversion']) return $b['conversion'] <=> $a['conversion'];
            return strcmp($a['inci_name'], $b['inci_name']);
        });

        return response()->json([
            'formula' => [
                'id' => $formula->id,
                'formula_no' => $formula->formula_no,
                'product_name' => $formula->product_name,
                'total_percentage' => (float)$formula->total_percentage,
                'customer' => $formula->customer ? $formula->customer->full_name : '-',
            ],
            'bpomData' => $bpomData,
            'ingredients' => $ingredients,
            'flatRows' => $flatRows,
        ]);
    }

    public function print(Request $request, $id)
    {
        $type = $request->query('type', 'rnd');
        $formula = Formula::with([
            'customer',
            'specification',
            'purchaseOrderItems.purchaseOrder',
            'details.ingredientMaster.inciMaps.ingredientFunction',
            'details.supplier',
            'details.function'
        ])->findOrFail($id);

        $bpomProduct = \DB::table('t_bpom_product')
            ->join('t_bpom', 't_bpom_product.bpom_id', '=', 't_bpom.id')
            ->join('m_brand', 't_bpom.brand_id', '=', 'm_brand.id')
            ->where('t_bpom_product.formula_id', $formula->id)
            ->select('t_bpom_product.product_name', 'm_brand.brand_name')
            ->first();

        $ingredients = $formula->details->map(function ($detail, $index) {
            $ingredient = $detail->ingredientMaster;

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

        $flatRows = [];
        foreach ($ingredients as $ingredient) {
            if (!$ingredient['has_inciname'] || count($ingredient['inciname_list']) === 0) continue;
            foreach ($ingredient['inciname_list'] as $inci) {
                $conversion = ((float)$ingredient['percentage'] / 100) * (float)$inci['percentage_breakdown'];
                $flatRows[] = [
                    'ingredient_name' => $ingredient['ingredient_name'],
                    'inci_name'       => $inci['inci_name'],
                    'function_name'   => $inci['function_name'],
                    'supplier'        => $ingredient['supplier'],
                    'conversion'      => $conversion,
                ];
            }
        }
        if ($type === 'regist') {
            usort($flatRows, function ($a, $b) {
                if ($b['conversion'] != $a['conversion']) {
                    return $b['conversion'] <=> $a['conversion'];
                }
                return strcmp($a['inci_name'], $b['inci_name']);
            });
        }

        $pdf = new FormulationIncinamePrintFpdf($formula, $bpomProduct, $flatRows);
        $content = $pdf->build();

        return response($content, 200, [
            'Content-Type'        => 'application/pdf',
            'Content-Disposition' => 'inline; filename="' . $pdf->getFilename() . '"',
        ]);
    }

}
