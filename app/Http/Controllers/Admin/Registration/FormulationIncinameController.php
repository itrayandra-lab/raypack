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
                ->with(['customer', 'purchaseOrderItems.product.brand', 'purchaseOrderItems' => function($q) {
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

                    return '<small>' . $prodDisplay . '</small>';
                })
                ->addColumn('penamaan_bpom', function($row) {
                    $bpomProduct = DB::table('t_bpom_product')
                        ->join('t_bpom', 't_bpom_product.bpom_id', '=', 't_bpom.id')
                        ->join('m_brand', 't_bpom.brand_id', '=', 'm_brand.id')
                        ->where('t_bpom_product.formula_id', $row->id)
                        ->select('t_bpom_product.product_name', 'm_brand.brand_name')
                        ->first();

                    if ($bpomProduct) {
                        return '<small class="text-success">' . $bpomProduct->brand_name . ' ' . $bpomProduct->product_name . '</small>';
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
                                <i class="fa fa-edit"></i> Update Inciname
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
            'purchaseOrderItems.purchaseOrder',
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

    public function print(Request $request, $id)
    {
        $type = $request->query('type', 'rnd'); // 'rnd' or 'regist'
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

        \Fpdf::AddPage('P', 'A4');
        \Fpdf::SetMargins(15, 15, 15);
        \Fpdf::SetAutoPageBreak(true, 15);
        \Fpdf::AliasNbPages();
        
        $printableWidth = 210 - 15 - 15;
        
        // Watermark
        $logoPath = public_path('assets/watermak.png');
        if (file_exists($logoPath)) {
            $logoWidth = 60;
            $logoHeight = 50;
            $watermarkX = (210 - $logoWidth) / 2;
            $watermarkY = (297 - $logoHeight) / 2;
            \Fpdf::Image($logoPath, $watermarkX, $watermarkY, $logoWidth, $logoHeight);
        }
        
        $startY = \Fpdf::GetY();
        
        // Logo Company
        $logoCompanyPath = public_path('assets/logo.png');
        if (file_exists($logoCompanyPath)) {
            \Fpdf::Image($logoCompanyPath, 15, $startY, 25);
        }
        
        // Company Header
        \Fpdf::SetFont('Arial', 'B', 12);
        \Fpdf::SetXY(45, $startY);
        \Fpdf::Cell(135, 6, 'Lunaray Beauty Factory', 0, 1, 'L');
        
        \Fpdf::SetFont('Arial', '', 8);
        \Fpdf::SetX(45);
        $alamat = 'Nanjung Industrial Park, Jl. Terusan Nanjung Kav.9, Sukabirus, Kec. Margaasih, Kabupaten Bandung, Jawa Barat 40217';
        \Fpdf::MultiCell(135, 4, $alamat, 0, 'L');
        
        \Fpdf::SetX(45);
        \Fpdf::Cell(135, 4, 'Telp. 0822-8959-4567 / (022) 86691991', 0, 1, 'L');
        
        \Fpdf::SetX(45);
        $appUrl = env('URL_PRINT', env('APP_URL', 'https://lunaray.com'));
        \Fpdf::Cell(135, 4, $appUrl, 0, 1, 'L');
        
        \Fpdf::Ln(3);
        
        // Line separator
        \Fpdf::SetLineWidth(0.5);
        \Fpdf::Line(15, \Fpdf::GetY(), 195, \Fpdf::GetY());
        \Fpdf::Ln(3);
        
        // Two Column Layout with vertical separator
        $colWidth = ($printableWidth - 5) / 2;
        $startY = \Fpdf::GetY();
        
        // Left Column - Formula Information
        // Label width=40, colon=3, value width=$colWidth-43
        $lblW  = 40;
        $colW  = 3;
        $valW  = $colWidth - $lblW - $colW; // remaining width for value

        \Fpdf::SetFont('Arial', 'B', 8);
        \Fpdf::SetTextColor(0, 0, 0);
        \Fpdf::SetX(15);
        \Fpdf::Cell($lblW, 5, 'No Formulasi', 0, 0, 'L');
        \Fpdf::Cell($colW, 5, ':', 0, 0, 'C');
        \Fpdf::SetFont('Arial', '', 8);
        \Fpdf::Cell($valW, 5, $formula->formula_no, 0, 1, 'L');

        \Fpdf::SetFont('Arial', 'B', 8);
        \Fpdf::SetX(15);
        \Fpdf::Cell($lblW, 5, 'Merek', 0, 0, 'L');
        \Fpdf::Cell($colW, 5, ':', 0, 0, 'C');
        \Fpdf::SetFont('Arial', '', 8);
        \Fpdf::Cell($valW, 5, $bpomProduct ? $bpomProduct->brand_name : '-', 0, 1, 'L');

        \Fpdf::SetFont('Arial', 'B', 8);
        \Fpdf::SetX(15);
        \Fpdf::Cell($lblW, 5, 'Penamaan Notifikasi', 0, 0, 'L');
        \Fpdf::Cell($colW, 5, ':', 0, 0, 'C');
        \Fpdf::SetFont('Arial', '', 8);
        $penamaan = $bpomProduct ? $bpomProduct->brand_name . ' ' . $bpomProduct->product_name : '-';
        \Fpdf::MultiCell($valW, 5, $penamaan, 0, 'L');

        \Fpdf::SetFont('Arial', 'B', 8);
        \Fpdf::SetX(15);
        \Fpdf::Cell($lblW, 5, 'Nama Produk', 0, 0, 'L');
        \Fpdf::Cell($colW, 5, ':', 0, 0, 'C');
        \Fpdf::SetFont('Arial', '', 8);
        \Fpdf::MultiCell($valW, 5, $formula->product_name ?? '-', 0, 'L');

        \Fpdf::SetFont('Arial', 'B', 8);
        \Fpdf::SetX(15);
        \Fpdf::Cell($lblW, 5, 'Customer', 0, 0, 'L');
        \Fpdf::Cell($colW, 5, ':', 0, 0, 'C');
        \Fpdf::SetFont('Arial', '', 8);
        \Fpdf::MultiCell($valW, 5, $formula->customer ? $formula->customer->full_name : '-', 0, 'L');

        $leftEndY = \Fpdf::GetY();
        
        // Draw vertical separator line
        \Fpdf::SetLineWidth(0.3);
        \Fpdf::Line(15 + $colWidth + 2.5, $startY, 15 + $colWidth + 2.5, max($leftEndY, $startY + 25));
        
        // Right Column
        \Fpdf::SetXY(15 + $colWidth + 5, $startY);
        
        $spec = $formula->specification; // may be null if not yet created
        
        \Fpdf::SetFont('Arial', 'B', 8);
        \Fpdf::Cell(35, 5, 'Netto', 0, 0, 'L');
        \Fpdf::Cell(3, 5, ':', 0, 0, 'C');
        \Fpdf::SetFont('Arial', '', 8);
        $netto = rtrim(rtrim(number_format($formula->netto, 3), '0'), '.') . ' ' . $formula->unit;
        \Fpdf::Cell($colWidth - 38, 5, $netto, 0, 1, 'L');
        
        \Fpdf::SetX(15 + $colWidth + 5);
        \Fpdf::SetFont('Arial', 'B', 8);
        \Fpdf::Cell(35, 5, 'Tanggal', 0, 0, 'L');
        \Fpdf::Cell(3, 5, ':', 0, 0, 'C');
        \Fpdf::SetFont('Arial', '', 8);
        \Fpdf::Cell($colWidth - 38, 5, $formula->trial_date ? $formula->trial_date->format('d/m/Y') : '-', 0, 1, 'L');
        
        \Fpdf::SetX(15 + $colWidth + 5);
        \Fpdf::SetFont('Arial', 'B', 8);
        \Fpdf::Cell(35, 5, 'Percobaan', 0, 0, 'L');
        \Fpdf::Cell(3, 5, ':', 0, 0, 'C');
        \Fpdf::SetFont('Arial', '', 8);
        \Fpdf::Cell($colWidth - 38, 5, $formula->trial_no ?? '-', 0, 1, 'L');
        $packagingName = $spec && $spec->packagingType ? $spec->packagingType->package_name : '-';
        \Fpdf::SetX(15 + $colWidth + 5);
        \Fpdf::SetFont('Arial', 'B', 8);
        \Fpdf::Cell(35, 5, 'Kemasan', 0, 0, 'L');
        \Fpdf::Cell(3, 5, ':', 0, 0, 'C');
        \Fpdf::SetFont('Arial', '', 8);
        \Fpdf::Cell($colWidth - 38, 5, $packagingName, 0, 1, 'L');
        
        \Fpdf::SetX(15 + $colWidth + 5);
        \Fpdf::SetFont('Arial', 'B', 8);
        \Fpdf::Cell(35, 5, 'Analyst', 0, 0, 'L');
        \Fpdf::Cell(3, 5, ':', 0, 0, 'C');
        \Fpdf::SetFont('Arial', '', 8);
        \Fpdf::Cell($colWidth - 38, 5, auth()->user()->name ?? '-', 0, 1, 'L');
        
        $rightEndY = \Fpdf::GetY();
        
        // Set Y to max of both columns
        \Fpdf::SetY(max($leftEndY, $rightEndY));
        \Fpdf::Ln(3);
        
        // Specification Section Header with underline
        \Fpdf::SetFont('Arial', 'B', 9);
        \Fpdf::Cell($printableWidth, 5, 'Spesifikasi', 0, 1, 'L');
        \Fpdf::SetLineWidth(0.3);
        \Fpdf::Line(15, \Fpdf::GetY(), 195, \Fpdf::GetY());
        \Fpdf::Ln(2);
        
        \Fpdf::SetFont('Arial', '', 8);
        
        // Specification with vertical separator
        $specStartY = \Fpdf::GetY();
        
        // Left side specifications
        \Fpdf::SetFont('Arial', 'B', 8);
        \Fpdf::Cell(45, 5, 'Bentuk', 0, 0, 'L');
        \Fpdf::Cell(3, 5, ':', 0, 0, 'C');
        \Fpdf::SetFont('Arial', '', 8);
        \Fpdf::Cell($colWidth - 48, 5, $spec?->form_types ?? '-', 0, 0, 'L');
        
        \Fpdf::SetX(15 + $colWidth + 5);
        \Fpdf::SetFont('Arial', 'B', 8);
        \Fpdf::Cell(35, 5, 'Bau', 0, 0, 'L');
        \Fpdf::Cell(3, 5, ':', 0, 0, 'C');
        \Fpdf::SetFont('Arial', '', 8);
        \Fpdf::Cell($colWidth - 38, 5, $spec?->odor ?? '-', 0, 1, 'L');
        
        \Fpdf::SetFont('Arial', 'B', 8);
        \Fpdf::Cell(45, 5, 'Warna', 0, 0, 'L');
        \Fpdf::Cell(3, 5, ':', 0, 0, 'C');
        \Fpdf::SetFont('Arial', '', 8);
        \Fpdf::Cell($colWidth - 48, 5, $spec?->color ?? '-', 0, 0, 'L');
        
        \Fpdf::SetX(15 + $colWidth + 5);
        \Fpdf::SetFont('Arial', 'B', 8);
        \Fpdf::Cell(35, 5, 'Viscositas', 0, 0, 'L');
        \Fpdf::Cell(3, 5, ':', 0, 0, 'C');
        \Fpdf::SetFont('Arial', '', 8);
        $viscosity = ($spec?->range_standard ?? '-') . ' | ' . ($spec?->range_result ?? '-');
        \Fpdf::Cell($colWidth - 38, 5, $viscosity, 0, 1, 'L');
        
        \Fpdf::SetFont('Arial', 'B', 8);
        \Fpdf::Cell(45, 5, 'PH', 0, 0, 'L');
        \Fpdf::Cell(3, 5, ':', 0, 0, 'C');
        \Fpdf::SetFont('Arial', '', 8);
        $ph = ($spec?->ph_standard ?? '-') . ' | ' . ($spec?->ph_result ?? '-');
        \Fpdf::Cell($colWidth - 48, 5, $ph, 0, 0, 'L');
        
        \Fpdf::SetX(15 + $colWidth + 5);
        \Fpdf::SetFont('Arial', 'B', 8);
        \Fpdf::Cell(35, 5, 'Homogenitas', 0, 0, 'L');
        \Fpdf::Cell(3, 5, ':', 0, 0, 'C');
        \Fpdf::SetFont('Arial', '', 8);
        \Fpdf::Cell($colWidth - 38, 5, $spec?->homogeneity ?? '-', 0, 1, 'L');
        
        $specEndY = \Fpdf::GetY();
        
        // Draw vertical separator line for specification
        \Fpdf::SetLineWidth(0.3);
        \Fpdf::Line(15 + $colWidth + 2.5, $specStartY, 15 + $colWidth + 2.5, $specEndY);
        
        \Fpdf::Ln(3);
        
        // ── Flatten & sort berdasarkan type ──────────────────────────────────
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
            usort($flatRows, function($a, $b) {
                if ($b['conversion'] != $a['conversion']) {
                    return $b['conversion'] <=> $a['conversion']; // desc konversi
                }
                return strcmp($a['inci_name'], $b['inci_name']); // asc inci_name jika sama
            });
        }
        // type=rnd: urutan asli (sesuai urutan bahan baku di formula), tidak di-sort

        // Kolom: No(8) BahanBaku(48) Inciname(45) %(14) Fungsi(35) Supplier(30) = 180
        $cW  = [8, 48, 45, 14, 35, 30];
        $rH  = 6; // tinggi baris tetap
        $lH  = 4; // line height untuk MultiCell

        $drawHeader = function() use ($cW, $rH) {
            \Fpdf::SetFont('Arial', 'B', 7);
            \Fpdf::SetFillColor(64, 64, 64);
            \Fpdf::SetTextColor(255, 255, 255);
            \Fpdf::Cell($cW[0], $rH, 'No',         1, 0, 'C', true);
            \Fpdf::Cell($cW[1], $rH, 'Bahan Baku', 1, 0, 'C', true);
            \Fpdf::Cell($cW[2], $rH, 'Inciname',   1, 0, 'C', true);
            \Fpdf::Cell($cW[3], $rH, '%',           1, 0, 'C', true);
            \Fpdf::Cell($cW[4], $rH, 'Fungsi',      1, 0, 'C', true);
            \Fpdf::Cell($cW[5], $rH, 'Supplier',    1, 1, 'C', true);
            \Fpdf::SetFont('Arial', '', 7);
            \Fpdf::SetTextColor(0, 0, 0);
        };

        // Helper: hitung berapa baris teks dalam lebar kolom
        $countLines = function(string $text, float $colW) use ($lH): int {
            // Estimasi: ~1.7 karakter per mm pada font Arial 7
            $charsPerLine = max(1, (int)floor($colW / 1.85));
            $lines = 0;
            foreach (explode("\n", wordwrap($text, $charsPerLine, "\n", true)) as $line) {
                $lines++;
            }
            return max(1, $lines);
        };

        $drawHeader();

        $no = 1;
        foreach ($flatRows as $row) {
            $convFormatted = rtrim(rtrim(number_format($row['conversion'], 6, '.', ''), '0'), '.') . '%';

            // Hitung tinggi baris berdasarkan kolom yang paling banyak baris
            $lines = max(
                $countLines($row['ingredient_name'], $cW[1]),
                $countLines($row['inci_name'],        $cW[2]),
                $countLines($row['function_name'],    $cW[4]),
                $countLines($row['supplier'],         $cW[5])
            );
            $rowH = max($rH, $lines * $lH + 1);

            // Page break
            if (\Fpdf::GetY() + $rowH > 275) {
                \Fpdf::AddPage();
                $logoPath = public_path('assets/watermak.png');
                if (file_exists($logoPath)) {
                    \Fpdf::Image($logoPath, (210-60)/2, (297-50)/2, 60, 50);
                }
                $drawHeader();
            }

            $x = \Fpdf::GetX();
            $y = \Fpdf::GetY();

            // No — Cell biasa, tinggi penuh
            \Fpdf::SetXY($x, $y);
            \Fpdf::Cell($cW[0], $rowH, $no++, 1, 0, 'C');

            // Bahan Baku — MultiCell, lalu kembali ke posisi
            \Fpdf::SetXY($x + $cW[0], $y);
            \Fpdf::MultiCell($cW[1], $lH, $row['ingredient_name'], 0, 'L');
            // Gambar border kotak manual
            \Fpdf::Rect($x + $cW[0], $y, $cW[1], $rowH);

            // Inciname
            \Fpdf::SetXY($x + $cW[0] + $cW[1], $y);
            \Fpdf::MultiCell($cW[2], $lH, $row['inci_name'], 0, 'L');
            \Fpdf::Rect($x + $cW[0] + $cW[1], $y, $cW[2], $rowH);

            // %
            \Fpdf::SetXY($x + $cW[0] + $cW[1] + $cW[2], $y);
            \Fpdf::Cell($cW[3], $rowH, $convFormatted, 1, 0, 'R');

            // Fungsi
            \Fpdf::SetXY($x + $cW[0] + $cW[1] + $cW[2] + $cW[3], $y);
            \Fpdf::MultiCell($cW[4], $lH, $row['function_name'], 0, 'L');
            \Fpdf::Rect($x + $cW[0] + $cW[1] + $cW[2] + $cW[3], $y, $cW[4], $rowH);

            // Supplier
            \Fpdf::SetXY($x + $cW[0] + $cW[1] + $cW[2] + $cW[3] + $cW[4], $y);
            \Fpdf::MultiCell($cW[5], $lH, $row['supplier'], 0, 'L');
            \Fpdf::Rect($x + $cW[0] + $cW[1] + $cW[2] + $cW[3] + $cW[4], $y, $cW[5], $rowH);

            // Pindah ke baris berikutnya
            \Fpdf::SetXY($x, $y + $rowH);
        }

        // ── Baris Total ───────────────────────────────────────────────────────
        $totalConversion = array_sum(array_column($flatRows, 'conversion'));
        $totalFormatted  = rtrim(rtrim(number_format($totalConversion, 4, '.', ''), '0'), '.') . '%';

        \Fpdf::SetFont('Arial', 'B', 7);
        \Fpdf::SetFillColor(230, 230, 230);
        \Fpdf::Cell($cW[0] + $cW[1] + $cW[2], $rH, 'TOTAL KONVERSI', 1, 0, 'R', true);
        \Fpdf::Cell($cW[3], $rH, $totalFormatted, 1, 0, 'R', true);
        \Fpdf::Cell($cW[4] + $cW[5], $rH, '', 1, 1, 'L', true);
        \Fpdf::SetFont('Arial', '', 7);
        \Fpdf::SetFillColor(255, 255, 255);
        
        \Fpdf::Output('I', 'Breakdown_INCINAME_' . $formula->formula_no . '.pdf');
        exit;
    }

}
