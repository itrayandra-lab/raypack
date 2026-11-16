<?php

namespace App\Http\Controllers\Admin\Warehouse;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\Stock;
use App\Models\StockCoa;
use App\Models\MixingQc;
use App\Models\MixingQcItem;
use Illuminate\Support\Facades\DB;
use App\Fpdf\QcInspectionPrintFpdf;
use App\Services\StockService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Yajra\DataTables\Facades\DataTables;

class QcController extends Controller
{
    public function __construct(private StockService $stockService) {}

    /**
     * Daftar stok dengan status_qc IN ('Check QC', 'Karantina') dari semua gudang.
     * Support filter warehouses_category dan search batch/item.
     */
    public function antrian(Request $request)
    {
        abort_unless(auth()->user()->can('qc.view'), 403);

        // Deteksi route name untuk filter gudang otomatis
        $routeName = $request->route()->getName();
        $warehouseMap = [
            'warehouse.qc.bahan-baku'  => 'Gudang Bahan Baku',
            'warehouse.qc.kemasan'     => 'Gudang Bahan Pengemas',
            'warehouse.qc.produk-jadi' => 'Gudang Produk Jadi',
        ];
        $warehouseFilter = $warehouseMap[$routeName] ?? $request->get('warehouse_filter', '');

        $isProdukJadi = $routeName === 'warehouse.qc.produk-jadi';

        $pageMap = [
            'warehouse.qc.bahan-baku'  => 'QC - Bahan Baku',
            'warehouse.qc.kemasan'     => 'QC - Kemasan',
            'warehouse.qc.produk-jadi' => 'QC - Produk Jadi',
        ];
        $pageTitle = $pageMap[$routeName] ?? 'QC - Antrian';

        if ($request->ajax()) {
            $statusFilter = $request->get('status_filter', 'antrian');
            $with = ['ingredientTechnical', 'packagingType.product.brand', 'packagingType.uom', 'packagingType.supplier', 'supplier', 'uom', 'warehouse', 'returBarangItems.returBarang'];
            if ($isProdukJadi) {
                $with[] = 'productionItem.production.product.brand';
                $with[] = 'productionItem.production.uom';
            }
            $query = Stock::with($with)
                ->orderBy('last_updated', 'desc');

            // Filter status dari card
            if ($statusFilter === 'antrian') {
                // Antrian hanya batch yang benar-benar ada (qty > 0):
                // batch habis diretur tetap membawa status lamanya, tapi tidak perlu diproses lagi.
                $query->whereIn('status_qc', ['Check QC', 'Karantina'])
                      ->where('qty_total', '>', 0);
            } elseif ($statusFilter === 'semua') {
                // semua status
            } else {
                $query->where('status_qc', $statusFilter);
            }

            // Filter warehouse category (dari route atau query param)
            if ($warehouseFilter) {
                $query->where('warehouses_category', $warehouseFilter);
            }

            // Filter custom dari dropdown (backward compatibility)
            if ($request->filled('warehouses_category')) {
                $query->where('warehouses_category', $request->warehouses_category);
            }

            // Filter custom dari input search atas
            $search = $request->input('search');
            if (is_array($search)) {
                $search = $search['value'] ?? '';
            }
            $search = trim((string) $search);

            if ($search !== '') {
                $query->where(function ($q) use ($search, $isProdukJadi) {
                    $q->where('batch_number', 'like', "%{$search}%")
                      ->orWhere('warehouses_category', 'like', "%{$search}%")
                      ->orWhereHas('ingredientTechnical', function ($iq) use ($search) {
                          $iq->where('ingredient_name', 'like', "%{$search}%");
                      })
                      ->orWhereHas('packagingType', function ($pq) use ($search) {
                          $pq->where('package_name', 'like', "%{$search}%");
                      })
                      ->orWhereHas('supplier', function ($sq) use ($search) {
                          $sq->where('supplier_name', 'like', "%{$search}%")
                             ->orWhere('prefix', 'like', "%{$search}%");
                      });

                    // Produk jadi: cari langsung dari tabel produk (item_id = m_products.id).
                    if ($isProdukJadi) {
                        $q->orWhere(function ($sq) use ($search) {
                            $sq->where('item_type', 'FinishGoodItem')
                               ->whereIn('item_id', Product::query()
                                   ->where(function ($pq) use ($search) {
                                       $pq->where('name', 'like', "%{$search}%")
                                          ->orWhere('sku_code', 'like', "%{$search}%")
                                          ->orWhereHas('brand', fn($bq) => $bq->where('brand_name', 'like', "%{$search}%"));
                                   })
                                   ->select('id'));
                        });
                    }
                });
            }

            return DataTables::of($query)
                ->addIndexColumn()
                ->addColumn('item_name', function ($stock) use ($isProdukJadi) {
                    if ($isProdukJadi) {
                        $product = $stock->item_type === 'FinishGoodItem' ? $stock->item : null;

                        if ($product) {
                            $brand = optional($product->brand)->brand_name;
                            return trim(($brand ? $brand . ' ' : '') . $product->name);
                        }

                        return $stock->produk_label;
                    }
                    if ($stock->item_type === 'PackagingType') {
                        return $stock->packagingType ? \App\Models\PackagingType::formatDisplayName($stock->packagingType) : '-';
                    }
                    return $stock->ingredientTechnical?->ingredient_name ?? '-';
                })
                ->addColumn('date_in_fmt', fn($s) => $s->date_in ? $s->date_in->format('d/m/Y') : '-')
                ->addColumn('expired_date_fmt', fn($s) => $s->expiry_date ? $s->expiry_date->format('d/m/Y') : '-')
                ->addColumn('qty_display', function ($stock) {
                    $qty = rtrim(rtrim(number_format($stock->qty_total, 3, '.', ','), '0'), '.');
                    $uom = $stock->uom?->symbol ?? '-';
                    return $qty . ' ' . $uom;
                })
                ->addColumn('supplier_name', function ($s) {
                    if (!$s->supplier) return '-';
                    return $s->supplier->prefix
                        ? $s->supplier->prefix . ' ' . $s->supplier->supplier_name
                        : $s->supplier->supplier_name;
                })
                ->addColumn('status_badge', function ($stock) {
                    $badgeMap = ['Check QC' => 'warning', 'Karantina' => 'info', 'Release' => 'success', 'Tolak' => 'danger'];
                    $badge = '<span class="label label-' . ($badgeMap[$stock->status_qc] ?? 'default') . '">' . $stock->status_qc . '</span>';

                    // Badge "Diretur" jika batch pernah dikembalikan ke supplier
                    if ($stock->returBarangItems->isNotEmpty()) {
                        $totalRetur  = $stock->returBarangItems->sum('qty_retur');
                        $nomorRetur  = $stock->returBarangItems->map(fn($ri) => $ri->returBarang?->nomor_retur)->filter()->unique()->implode(', ');
                        $title       = $nomorRetur ? "No. Retur: {$nomorRetur}" : '';
                        $badge .= ' <span class="label label-default" title="' . e($title) . '" style="margin-left:4px"><i class="fa fa-undo"></i> Diretur (' . rtrim(rtrim(number_format($totalRetur, 3, '.', ','), '0'), '.') . ')</span>';
                    }

                    return $badge;
                })
            ->addColumn('action', function ($stock) {
                $btn = '';
                if (auth()->user()->can('qc.process')) {
                    $btn .= '<a href="' . route('warehouse.qc.proses', $stock) . '" class="btn btn-xs btn-primary"><i class="fa fa-flask"></i> Proses QC</a>';
                }
                return $btn;
            })
                // Filter untuk pencarian bawaan DataTables (kolom "Cari:")
                ->filterColumn('batch_number', function ($query, $keyword) {
                    $query->where('batch_number', 'like', "%{$keyword}%");
                })
                ->filterColumn('item_name', function ($query, $keyword) use ($isProdukJadi) {
                    $query->where(function ($q) use ($keyword, $isProdukJadi) {
                        $q->whereHas('ingredientTechnical', function ($iq) use ($keyword) {
                            $iq->where('ingredient_name', 'like', "%{$keyword}%");
                        })
                        ->orWhereHas('packagingType', function ($pq) use ($keyword) {
                            $pq->where('package_name', 'like', "%{$keyword}%");
                        });

                        if ($isProdukJadi) {
                            $q->orWhere(function ($sq) use ($keyword) {
                                $sq->where('item_type', 'FinishGoodItem')
                                   ->whereIn('item_id', Product::query()
                                       ->where(function ($pq) use ($keyword) {
                                           $pq->where('name', 'like', "%{$keyword}%")
                                              ->orWhere('sku_code', 'like', "%{$keyword}%")
                                              ->orWhereHas('brand', fn($bq) => $bq->where('brand_name', 'like', "%{$keyword}%"));
                                       })
                                       ->select('id'));
                            });
                        }
                    });
                })
                ->filterColumn('warehouses_category', function ($query, $keyword) {
                    $query->where('warehouses_category', 'like', "%{$keyword}%");
                })
                ->filterColumn('date_in_fmt', function ($query, $keyword) {
                    $query->whereDate('date_in', 'like', "%{$keyword}%");
                })
                ->filterColumn('supplier_name', function ($query, $keyword) {
                    $query->whereHas('supplier', function ($q) use ($keyword) {
                        $q->where('supplier_name', 'like', "%{$keyword}%")
                          ->orWhere('prefix', 'like', "%{$keyword}%");
                    });
                })
                ->filterColumn('status_badge', function ($query, $keyword) {
                    $query->where('status_qc', 'like', "%{$keyword}%");
                })
                ->rawColumns(['status_badge', 'action'])
                ->make(true);
        }

        $statusFilter = $request->get('status_filter', 'antrian');

        $countQuery = Stock::query();
        if ($warehouseFilter) {
            $countQuery->where('warehouses_category', $warehouseFilter);
        }
        $statusCounts = [
            'check_qc'  => (clone $countQuery)->where('status_qc', 'Check QC')->where('qty_total', '>', 0)->count(),
            'karantina' => (clone $countQuery)->where('status_qc', 'Karantina')->where('qty_total', '>', 0)->count(),
            'release'   => (clone $countQuery)->where('status_qc', 'Release')->count(),
            'tolak'     => (clone $countQuery)->where('status_qc', 'Tolak')->count(),
        ];
        $totalCount = (clone $countQuery)->whereIn('status_qc', ['Check QC', 'Karantina'])->where('qty_total', '>', 0)->count();

        $page = $pageTitle;
        $isBahanBaku = $routeName === 'warehouse.qc.bahan-baku';

        return view('pages.admin.warehouse.qc.antrian', compact('page', 'statusCounts', 'totalCount', 'statusFilter', 'isProdukJadi', 'isBahanBaku'));

    }

    /**
     * Tampilkan form proses QC untuk satu batch.
     */
    public function prosesQc(Stock $stock)
    {
        abort_unless(auth()->user()->can('qc.process'), 403);
        $stock->load(['ingredientTechnical', 'packagingType.product.brand', 'packagingType.uom', 'packagingType.supplier', 'supplier', 'uom', 'originalUom', 'convertedUom', 'warehouse', 'coa', 'movements', 'productionItem.production.product.brand', 'productionItem.production.uom']);

        // Ambil data sampling terakhir (jika ada)
        $lastSampling = $stock->movements()
            ->where('movement_type', 'Sampling')
            ->latest()
            ->first();

        $page = 'QC - Antrian';

        $inspection = $stock->qcInspection()->with('items')->first();
        $qcNo = $inspection?->qc_no ?? MixingQc::nextStockQcNo();
        $testRows = ($inspection ?? new MixingQc)->stockRows();

        return view('pages.admin.warehouse.qc.proses', compact('stock', 'page', 'lastSampling', 'inspection', 'qcNo', 'testRows'));
    }

    /** Cetak lembar pemeriksaan bahan baku (preview inline, ?download=1 untuk unduh). */
    public function pdf(Stock $stock)
    {
        abort_unless(auth()->user()->canAny(['qc.view', 'qc.process']), 403);
        $inspection = $stock->qcInspection()->with('items')->first();
        abort_unless($inspection, 404, 'Pemeriksaan belum disimpan.');
        $stock->load(['ingredientTechnical', 'packagingType.product.brand', 'packagingType.uom', 'supplier', 'uom', 'convertedUom']);

        $pdf = new QcInspectionPrintFpdf($stock, $inspection);
        $content = $pdf->build();
        $disposition = request()->boolean('download') ? 'attachment' : 'inline';

        return response($content, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => $disposition . '; filename="' . $pdf->getFilename() . '"',
        ]);
    }

    /** Simpan/ubah hasil pemeriksaan ke t_quality_check (+ t_quality_check_item) dengan context_type = Stock. */
    private function saveInspection(Request $request, Stock $stock): void
    {
        $tests = (array) $request->input('tests', []);

        // Tanpa isian pemeriksaan (alur lama) dan belum pernah disimpan: jangan buat record / nomor QC.
        $filled = collect($tests)->flatten()->filter(fn ($v) => trim((string) $v) !== '')->isNotEmpty()
            || trim((string) $request->input('kesimpulan')) !== ''
            || trim((string) $request->input('notes')) !== '';
        if (! $filled && ! $stock->qcInspection()->exists()) {
            return;
        }

        $statusMap = ['Release' => 'diterima', 'Tolak' => 'ditolak', 'Karantina' => 'pending'];
        $name = match ($stock->item_type) {
            'PackagingType' => $stock->packagingType ? \App\Models\PackagingType::formatDisplayName($stock->packagingType) : null,
            default => $stock->ingredientTechnical?->ingredient_name ?? $stock->produk_label,
        };

        DB::transaction(function () use ($request, $stock, $tests, $statusMap, $name) {
            $qc = $stock->qcInspection()->first() ?? new MixingQc([
                'type' => $stock->item_type === 'PackagingType' ? MixingQc::TYPE_PACKAGING : MixingQc::TYPE_RAW_MATERIAL,
                'context_type' => MixingQc::CONTEXT_STOCK,
                'context_id' => $stock->id,
                'qc_no' => MixingQc::nextStockQcNo(),
            ]);
            $qc->fill([
                'batch_no' => $stock->batch_number,
                'product_name' => $name,
                'quantity_sample' => $stock->qty_total,
                'uom' => $stock->convertedUom?->symbol ?? $stock->uom?->symbol,
                'catatan' => $request->input('kesimpulan'),
                'note' => $request->input('notes'),
                'tanggal' => $stock->date_in,
                'status' => $statusMap[$request->status] ?? 'pending',
                'checked_by' => Auth::id(),
                'checked_at' => now(),
            ])->save();

            foreach (MixingQc::STOCK_TESTS as $i => $tes) {
                MixingQcItem::updateOrCreate(
                    ['mixing_qc_id' => $qc->id, 'point_pengecekan' => $tes],
                    [
                        'standar' => trim((string) ($tests[$i]['spesifikasi'] ?? '')) ?: null,
                        'hasil' => trim((string) ($tests[$i]['hasil'] ?? '')) ?: null,
                    ]
                );
            }
        });
    }

    /**
     * Validasi input dan proses QC:
     * - Jika ada qty_sampling > 0: panggil StockService::processSampling()
     * - Panggil StockService::updateQcStatus() dengan status yang dipilih
     * - Jika ada file COA: simpan file dan buat/update StockCoa record
     */
    public function updateQc(Request $request, Stock $stock)
    {
        abort_unless(auth()->user()->can('qc.process'), 403);
        $request->validate([
            'status'           => 'required|in:Release,Tolak,Karantina',
            'qty_sampling'     => 'nullable|numeric|min:0',
            'uom_sampling'     => 'nullable|string',
            'qty_sampling_converted' => 'nullable|numeric|min:0',
            'coa_file'         => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:5120',
            'tests'            => 'nullable|array',
            'tests.*.spesifikasi' => 'nullable|string|max:255',
            'tests.*.hasil'    => 'nullable|string|max:255',
            'kesimpulan'       => 'nullable|string',
            'notes'            => 'nullable|string',
        ]);

        $userId = Auth::id();

        try {
            // Proses sampling jika ada qty > 0
            if ($request->filled('qty_sampling_converted') && (float) $request->qty_sampling_converted > 0) {
                $qtyConverted = (float) $request->qty_sampling_converted;
                
                // Validasi qty_sampling tidak melebihi qty_total
                if ($qtyConverted > $stock->qty_total) {
                    return response()->json([
                        'success' => false,
                        'message' => "Qty sampling ({$qtyConverted}) melebihi qty total ({$stock->qty_total})."
                    ], 422);
                }

                // Get original qty and uom from request
                $qtyOriginal = $request->filled('qty_sampling') ? (float) $request->qty_sampling : $qtyConverted;
                $uomSymbol = $request->input('uom_sampling', $stock->convertedUom?->symbol ?? $stock->uom?->symbol ?? 'gr');
                
                // Find UOM ID by symbol
                $originalUom = \App\Models\Uom::where('symbol', $uomSymbol)->first();
                $originalUomId = $originalUom ? $originalUom->id : ($stock->converted_uom_id ?? $stock->uom_id);

                $this->stockService->processSampling(
                    $stock,
                    $qtyConverted,
                    $userId,
                    $qtyOriginal,
                    $originalUomId
                );
                
                // Reload stock setelah sampling agar qty_total terupdate
                $stock->refresh();
            }

            // Update status QC
            $this->stockService->updateQcStatus($stock, $request->status, $userId);

            // Lembar pemeriksaan (spesifikasi & hasil manual)
            if ($stock->item_type !== 'FinishGoodItem') {
                // Dipisah dari alur utama: kegagalan simpan lembar tidak boleh membatalkan
                // sampling/status yang sudah diproses (bisa memicu sampling ganda saat disubmit ulang).
                try {
                    $this->saveInspection($request, $stock);
                } catch (\Throwable $e) {
                    report($e);
                }
            }

            // Upload COA jika ada file
            if ($request->hasFile('coa_file')) {
                $filePath = $request->file('coa_file')->store('coa', 'public');

                StockCoa::updateOrCreate(
                    ['stock_id' => $stock->id],
                    [
                        'file_path'  => $filePath,
                        'created_by' => $userId,
                    ]
                );
            }

            // Notify Product Development (PRD) about QC result
            $itemName = match ($stock->item_type) {
                'PackagingType' => $stock->packagingType
                    ? \App\Models\PackagingType::formatDisplayName($stock->packagingType)
                    : '-',
                'FinishGoodItem' => optional($stock->item)->name ?? '-',
                default => $stock->ingredientTechnical?->ingredient_name ?? '-',
            };
            $itemTypeLabel = $stock->item_type === 'FinishGoodItem' ? 'Produk Jadi' : 'Bahan Baku';
            $prdDiv = \App\Models\Division::where('code_div', 'PRD')->first();
            if ($prdDiv) {
                $statusLabel = $request->status;
                \App\Models\Notification::create([
                    'title'          => 'Hasil QC — ' . $statusLabel,
                    'message'        => $itemTypeLabel . ' <strong>' . $itemName . '</strong> (batch: ' . $stock->batch_number . ') telah selesai QC dengan status <strong>' . $statusLabel . '</strong>.',
                    'type'           => $request->status === 'Release' ? 'success' : ($request->status === 'Tolak' ? 'danger' : 'warning'),
                    'redirect_url'   => null,
                    'from_user_id'   => $userId,
                    'to_division_id' => $prdDiv->id,
                ]);
            }

            // Return JSON untuk AJAX
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json([
                    'success' => true,
                    'message' => 'Status QC batch ' . $stock->batch_number . ' berhasil diperbarui menjadi ' . $request->status . '.'
                ]);
            }

            return redirect()->back()
                ->with('success', 'Status QC batch ' . $stock->batch_number . ' berhasil diperbarui menjadi ' . $request->status . '.');
                
        } catch (\Exception $e) {
            // Return JSON error untuk AJAX
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Gagal memproses QC: ' . $e->getMessage()
                ], 422);
            }

            return back()->withInput()->with('error', 'Gagal memproses QC: ' . $e->getMessage());
        }
    }

    /**
     * Daftar stok yang sudah diproses QC (status_qc IN ('Release', 'Tolak')).
     * Support filter dan DataTables.
     */
    public function riwayat(Request $request)
    {
        abort_unless(auth()->user()->can('qc.view'), 403);
        if ($request->ajax()) {
            $query = Stock::with(['ingredientTechnical', 'packagingType.product.brand', 'packagingType.uom', 'packagingType.supplier', 'supplier', 'uom', 'warehouse', 'coa', 'movements'])
                ->whereIn('status_qc', ['Release', 'Tolak'])
                ->orderBy('last_updated', 'desc');

            if ($request->filled('warehouses_category')) {
                $query->where('warehouses_category', $request->warehouses_category);
            }

            if ($request->filled('status_qc')) {
                $query->where('status_qc', $request->status_qc);
            }

            if ($request->filled('search')) {
                $search = $request->search;
                $query->where(function ($q) use ($search) {
                    $q->where('batch_number', 'like', "%{$search}%")
                      ->orWhere('warehouses_category', 'like', "%{$search}%")
                      ->orWhereHas('ingredientTechnical', function ($iq) use ($search) {
                          $iq->where('ingredient_name', 'like', "%{$search}%");
                      })
                      ->orWhereHas('packagingType', function ($pq) use ($search) {
                          $pq->where('package_name', 'like', "%{$search}%");
                      });
                });
            }

            if ($request->filled('date_from')) {
                $query->whereDate('last_updated', '>=', $request->date_from);
            }

            if ($request->filled('date_to')) {
                $query->whereDate('last_updated', '<=', $request->date_to);
            }

            return DataTables::of($query)
                ->addIndexColumn()
                ->addColumn('item_name', function ($stock) {
                    if ($stock->item_type === 'PackagingType') {
                        return $stock->packagingType ? \App\Models\PackagingType::formatDisplayName($stock->packagingType) : '-';
                    }
                    return $stock->ingredientTechnical?->ingredient_name ?? '-';
                })
                ->addColumn('date_in_fmt', fn($s) => $s->date_in ? $s->date_in->format('d/m/Y') : '-')
                ->addColumn('qty_info', function ($stock) {
                    // Hitung total sampling
                    $totalSampling = $stock->movements()
                        ->where('movement_type', 'Sampling')
                        ->sum('qty_change'); // Sudah negatif
                    
                    $totalSampling = abs($totalSampling); // Jadikan positif untuk display
                    
                    // Gunakan qty_available (qty tersedia)
                    $qtyAvailable = $stock->qty_available;
                    $qty = rtrim(rtrim(number_format($qtyAvailable, 3, '.', ','), '0'), '.');
                    $uom = $stock->uom?->symbol ?? '-';
                    
                    $html = '<strong>' . $qty . ' ' . $uom . '</strong>';
                    
                    if ($totalSampling > 0) {
                        $samplingQty = rtrim(rtrim(number_format($totalSampling, 3, '.', ','), '0'), '.');
                        $html .= '<br><small style="color:#999;"><i class="fa fa-flask"></i> Sampling: ' . $samplingQty . ' ' . $uom . '</small>';
                    }
                    
                    return $html;
                })
                ->addColumn('status_badge', function ($stock) {
                    $badgeMap = ['Release' => 'success', 'Tolak' => 'danger'];
                    $badge = $badgeMap[$stock->status_qc] ?? 'default';
                    return '<span class="label label-' . $badge . '">' . $stock->status_qc . '</span>';
                })
                ->addColumn('last_updated_fmt', function ($s) {
                    return $s->last_updated ? \Carbon\Carbon::parse($s->last_updated)->format('d/m/Y H:i') : '-';
                })
                ->filterColumn('item_name', function ($query, $keyword) {
                    $query->where(function ($q) use ($keyword) {
                        $q->whereHas('ingredientTechnical', function ($iq) use ($keyword) {
                            $iq->where('ingredient_name', 'like', "%{$keyword}%");
                        })
                        ->orWhereHas('packagingType', function ($pq) use ($keyword) {
                            $pq->where('package_name', 'like', "%{$keyword}%");
                        });
                    });
                })
                ->rawColumns(['qty_info', 'status_badge'])
                ->make(true);
        }

        $page = 'QC - Riwayat';
        return view('pages.admin.warehouse.qc.riwayat', compact('page'));
    }
}
