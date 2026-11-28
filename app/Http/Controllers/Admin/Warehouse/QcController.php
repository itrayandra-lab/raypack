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

    /** Permission lihat QC untuk satu batch berdasarkan kategori gudangnya. */
    private function viewPermissionForStock(Stock $stock): string
    {
        return $stock->warehouses_category === 'Gudang Bahan Pengemas'
            ? 'qc.kemasan.view'
            : 'qc.bahan-baku.view';
    }

    /**
     * Daftar stok dengan status_qc IN ('Check QC', 'Karantina') dari semua gudang.
     * Support filter warehouses_category dan search batch/item.
     */
    public function antrian(Request $request)
    {
        // Deteksi route name untuk filter gudang otomatis
        $routeName = $request->route()->getName();

        $viewPermission = [
            'warehouse.qc.bahan-baku' => 'qc.bahan-baku.view',
            'warehouse.qc.kemasan'    => 'qc.kemasan.view',
        ][$routeName] ?? 'qc.produk-jadi.view';

        abort_unless(auth()->user()->can($viewPermission), 403);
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
            $statusFilter = $request->get('status_filter', 'Draft');
            $with = ['ingredientTechnical', 'packagingType.product.brand', 'packagingType.uom', 'packagingType.supplier', 'supplier', 'uom', 'warehouse', 'returBarangItems.returBarang', 'qcInspection.checker'];
            if ($isProdukJadi) {
                $with[] = 'productionItem.production.product.brand';
                $with[] = 'productionItem.production.uom';
            }
            $query = Stock::with($with)
                ->orderBy('last_updated', 'desc');

            // Filter status dari card
            // Draft = belum dibuka Proses QC-nya (belum ada lembar pemeriksaan);
            // Check QC = Proses QC sudah dibuka (lembar dibuat) tapi belum diputuskan.
            if ($statusFilter === 'antrian') {
                $query->whereIn('status_qc', ['Check QC', 'Karantina'])
                      ->where('qty_total', '>', 0);
            } elseif ($statusFilter === 'Draft') {
                $query->where('status_qc', 'Check QC')->where('qty_total', '>', 0)->whereDoesntHave('qcInspection');
            } elseif ($statusFilter === 'Check QC') {
                $query->where('status_qc', 'Check QC')->where('qty_total', '>', 0)->whereHas('qcInspection');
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
                          $pq->matchesDisplay($search);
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
                ->addColumn('qc_info', fn ($s) => '<strong>' . e($s->qcInspection?->qc_no ?: '-') . '</strong><br><small class="text-muted">' . e($s->batch_number) . '</small>')
                ->addColumn('produk', function ($s) {
                    $name = $s->item_type === 'PackagingType'
                        ? ($s->packagingType ? \App\Models\PackagingType::formatDisplayName($s->packagingType) : '-')
                        : ($s->ingredientTechnical?->ingredient_name ?? $s->produk_label ?? '-');
                    $sup = $s->supplier ?? $s->packagingType?->supplier;
                    $supTxt = $sup ? trim(($sup->prefix ? $sup->prefix . ' ' : '') . $sup->supplier_name) : '-';

                    return '<strong>' . e($name) . '</strong><br><small class="text-muted">' . e($supTxt) . '</small>';
                })
                ->addColumn('kedatangan', function ($s) {
                    $qty = rtrim(rtrim(number_format((float) $s->qty_total, 3, '.', ','), '0'), '.');
                    $uom = $s->convertedUom?->symbol ?? $s->uom?->symbol ?? '';

                    $ed = $s->expiry_date ? \Carbon\Carbon::parse($s->expiry_date)->format('m/y') : '-';

                    return '<strong>' . e(trim($qty . ' ' . $uom)) . ' / ED ' . e($ed) . '</strong><br><small class="text-muted">' . e($s->date_in ? $s->date_in->format('d/m/Y') : '-') . '</small>';
                })
                ->addColumn('tgl', function ($s) {
                    $qc = $s->qcInspection;
                    if (! $qc || ! $qc->checked_at) {
                        return '<span class="text-muted">-</span>';
                    }

                    return '<strong>' . e($qc->checked_at->format('d/m/Y')) . '</strong><br><small class="text-muted">' . e($qc->checker?->name ?? '-') . '</small>';
                })
                ->filterColumn('qc_info', function ($query, $k) {
                    $query->where(fn ($q) => $q->where('batch_number', 'like', "%{$k}%")
                        ->orWhereHas('qcInspection', fn ($i) => $i->where('qc_no', 'like', "%{$k}%")));
                })
                ->filterColumn('produk', function ($query, $k) {
                    $query->where(function ($q) use ($k) {
                        $q->whereHas('ingredientTechnical', fn ($i) => $i->where('ingredient_name', 'like', "%{$k}%"))
                            ->orWhereHas('packagingType', fn ($p) => $p->matchesDisplay($k))
                            ->orWhereHas('supplier', fn ($s) => $s->where('supplier_name', 'like', "%{$k}%")->orWhere('prefix', 'like', "%{$k}%"));
                    });
                })
                ->addColumn('status_badge', function ($stock) {
                    $badgeMap = ['Draft' => 'default', 'Check QC' => 'warning', 'Karantina' => 'info', 'Release' => 'success', 'Tolak' => 'danger'];
                    $label = ($stock->status_qc === 'Check QC' && ! $stock->qcInspection) ? 'Draft' : $stock->status_qc;
                    $badge = '<span class="label label-' . ($badgeMap[$label] ?? 'default') . '">' . $label . '</span>';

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
                $html = '<div class="btn-group">
                    <button type="button" class="btn btn-primary btn-xs dropdown-toggle" data-toggle="dropdown">
                        <i class="fa fa-cog"></i> Aksi <span class="caret"></span>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-right">
                        <li><a href="' . route('warehouse.qc.detail', $stock) . '"><i class="fa fa-eye"></i> Detail</a></li>';

                if (auth()->user()->can('qc.process')) {
                    $done = in_array($stock->status_qc, ['Release', 'Tolak'], true);
                    $html .= '<li><a href="' . route('warehouse.qc.proses', $stock) . '">'
                        . ($done ? '<i class="fa fa-pencil"></i> Edit' : '<i class="fa fa-flask"></i> Proses QC') . '</a></li>';
                }
                if ($stock->qcInspection && $stock->qcInspection->status !== 'draft') {
                    $html .= '<li><a href="' . route('warehouse.qc.pdf', $stock) . '" target="_blank" rel="noopener"><i class="fa fa-file-pdf-o"></i> Export PDF</a></li>';
                }

                return $html . '</ul></div>';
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
                            $pq->matchesDisplay($keyword);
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
                ->rawColumns(['qc_info', 'produk', 'kedatangan', 'tgl', 'status_badge', 'action'])
                ->make(true);
        }

        $statusFilter = $request->get('status_filter', 'Draft');

        $countQuery = Stock::query();
        if ($warehouseFilter) {
            $countQuery->where('warehouses_category', $warehouseFilter);
        }
        $statusCounts = [
            'semua'     => (clone $countQuery)->count(),
            'draft'     => (clone $countQuery)->where('status_qc', 'Check QC')->where('qty_total', '>', 0)->whereDoesntHave('qcInspection')->count(),
            'check_qc'  => (clone $countQuery)->where('status_qc', 'Check QC')->where('qty_total', '>', 0)->whereHas('qcInspection')->count(),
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
        $stock->load(['ingredientTechnical', 'packagingType.product.brand', 'packagingType.uom', 'packagingType.supplier', 'supplier', 'uom', 'originalUom', 'convertedUom', 'warehouse', 'coa', 'qcPhotos', 'movements', 'productionItem.production.product.brand', 'productionItem.production.uom']);

        // Ambil data sampling terakhir (jika ada)
        $lastSampling = $stock->movements()
            ->where('movement_type', 'Sampling')
            ->latest()
            ->first();

        $page = 'QC - Antrian';

        $inspection = $stock->qcInspection()->with('items')->first();

        // Klik Proses QC pada stok Draft: lembar dibuat (status draft) -> status tampil Check QC.
        if (! $inspection && $stock->status_qc === 'Check QC') {
            $name = match ($stock->item_type) {
                'PackagingType' => $stock->packagingType ? \App\Models\PackagingType::formatDisplayName($stock->packagingType) : null,
                default => $stock->ingredientTechnical?->ingredient_name ?? $stock->produk_label,
            };
            $inspection = MixingQc::create([
                'type' => self::inspectionType($stock),
                'context_type' => MixingQc::CONTEXT_STOCK,
                'context_id' => $stock->id,
                'qc_no' => MixingQc::nextStockQcNo(MixingQc::qcLetterForStock($stock)),
                'batch_no' => $stock->batch_number,
                'product_name' => $name,
                'quantity_sample' => null,
                'uom' => $stock->convertedUom?->symbol ?? $stock->uom?->symbol,
                'tanggal' => now(),
                'status' => 'draft',
            ]);
            $inspection->load('items');
        }

        $qcNo = $inspection?->qc_no ?? MixingQc::nextStockQcNo(MixingQc::qcLetterForStock($stock));
        // Kemasan: type P Primer (default), S Setiker, T Unit Box -> huruf nomor QC.
        $isPackaging = $stock->item_type === 'PackagingType';
        $qcType = 'P';
        $qcNos = [];
        if ($isPackaging) {
            $qcType = preg_match('/^\d{4}-([PST])/', (string) $qcNo, $m) ? $m[1] : 'P';
            foreach (['P', 'S', 'T'] as $letter) {
                $qcNos[$letter] = $letter === $qcType ? $qcNo : MixingQc::nextStockQcNo($letter);
            }
        }

        // Spesifikasi (menu Spesifikasi QC) jadi isian awal kolom Spesifikasi; tetap bisa diedit.
        $specType = $isPackaging ? \App\Models\QcSpecification::TYPE_PACKAGING : \App\Models\QcSpecification::TYPE_RAW_MATERIAL;
        $specMap = \App\Models\QcSpecification::specificationMap($specType, (int) $stock->item_id);
        $testRows = ($inspection ?? new MixingQc(['type' => self::inspectionType($stock)]))->stockRows($specMap);
        $specMissing = $specMap === [] ? ($isPackaging ? 'Spesifikasi Bahan Pengemas' : 'Spesifikasi Bahan Baku') : null;

        $specCreate = $this->specCreateData($specType, (int) $stock->item_id, $isPackaging
            ? ($stock->packagingType ? \App\Models\QcSpecification::packagingDisplayName($stock->packagingType) : '-')
            : (string) $stock->produk_label);

        return view('pages.admin.warehouse.qc.proses', compact('stock', 'page', 'lastSampling', 'inspection', 'qcNo', 'testRows', 'isPackaging', 'qcType', 'qcNos', 'specMissing', 'specCreate'));
    }

    /** Data modal "Buat Spesifikasi" langsung dari halaman pengecekan. */
    private function specCreateData(string $type, int $subjectId, string $subject): array
    {
        $cfg = \App\Models\QcSpecification::TYPES[$type];
        $spec = \App\Models\QcSpecification::findFor($type, $subjectId);

        return [
            'label' => $cfg['label'],
            'slug' => $cfg['slug'],
            'exists' => (bool) $spec,
            'can_edit' => auth()->user()->can('edit ' . $cfg['permission']),
            'url' => $spec ? route('qc.specifications.update', [$cfg['slug'], $spec->id]) : route('qc.specifications.store', $cfg['slug']),
            'update_base' => route('qc.specifications.update', [$cfg['slug'], '__ID__']),
            'physical_form' => $spec?->physical_form,
            'items' => $spec ? $spec->items()->get(['specification_point', 'specification', 'method'])->keyBy('specification_point')->map(fn ($i) => ['specification' => $i->specification, 'method' => $i->method])->all() : (object) [],
            'key' => $type === \App\Models\QcSpecification::TYPE_PACKAGING ? 'packaging_type_id' : 'ingredient_technical_id',
            'id' => $subjectId,
            'subject' => $subject,
            'points' => \App\Models\QcSpecification::defaultPoints($type),
            'can' => auth()->user()->can('create ' . $cfg['permission']),
        ];
    }

    /** Hapus satu foto pengecekan (AJAX). */
    public function destroyPhoto(\App\Models\StockQcPhoto $photo)
    {
        abort_unless(auth()->user()->can('qc.process'), 403);

        \Illuminate\Support\Facades\Storage::disk('public')->delete($photo->file_path);
        $photo->delete();

        return response()->json(['success' => true, 'message' => 'Foto dihapus.']);
    }

    /** Detail (read-only) hasil QC satu batch. */
    public function detail(Stock $stock)
    {
        abort_unless(auth()->user()->can($this->viewPermissionForStock($stock)), 403);
        $stock->load(['ingredientTechnical', 'packagingType.product.brand', 'packagingType.uom', 'supplier', 'uom', 'convertedUom', 'coa']);
        $inspection = $stock->qcInspection()->with(['items', 'checker'])->first();
        $testRows = ($inspection ?? new MixingQc(['type' => self::inspectionType($stock)]))->stockRows();
        $page = 'QC - Detail';

        return view('pages.admin.warehouse.qc.detail', compact('stock', 'page', 'inspection', 'testRows'));
    }

    /** Cetak lembar pemeriksaan bahan baku (preview inline, ?download=1 untuk unduh). */
    public function pdf(Stock $stock)
    {
        abort_unless(auth()->user()->can($this->viewPermissionForStock($stock)), 403);
        $inspection = $stock->qcInspection()->with('items')->first();
        abort_unless($inspection, 404, 'Pemeriksaan belum disimpan.');
        $stock->load(['ingredientTechnical', 'packagingType.product.brand', 'packagingType.uom', 'supplier', 'uom', 'convertedUom']);

        // Standar kosong pada hasil pengecekan dilengkapi dari spesifikasi (hanya untuk cetak, tidak disimpan).
        $specType = $stock->item_type === 'PackagingType' ? \App\Models\QcSpecification::TYPE_PACKAGING : \App\Models\QcSpecification::TYPE_RAW_MATERIAL;
        $specMap = \App\Models\QcSpecification::specificationMap($specType, (int) $stock->item_id);
        foreach ($inspection->items as $it) {
            if (trim((string) $it->standard) === '' && ! empty($specMap[$it->check_point])) {
                $it->standard = $specMap[$it->check_point];
            }
        }

        $kopType = match ($stock->item_type) {
            'PackagingType' => 'packaging_material_testing_record',
            'FinishGoodItem' => 'finished_good_testing_record',
            default => 'raw_material_testing_record',
        };
        // Kop sesuai jenis; jika belum dibuat, pakai kop Catatan Pengujian Produk Ruahan.
        $findKop = fn (string $type) => \App\Models\KopBatchRecord::with([
            'preparedBy.employee', 'reviewedBy.employee', 'approvedBy.employee', 'replaces',
        ])->where('is_active', true)->where('type', $type)->latest()->first();
        $kop = $findKop($kopType) ?? $findKop('ruahan_testing_record');

        $pdf = new QcInspectionPrintFpdf($stock, $inspection, $kop, auth()->user());
        $content = $pdf->build();
        $disposition = request()->boolean('download') ? 'attachment' : 'inline';

        return response($content, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => $disposition . '; filename="' . $pdf->getFilename() . '"',
        ]);
    }

    private static function inspectionType(Stock $stock): string
    {
        return match ($stock->item_type) {
            'PackagingType' => MixingQc::TYPE_PACKAGING,
            'FinishGoodItem' => MixingQc::TYPE_FINISHED_GOOD,
            default => MixingQc::TYPE_RAW_MATERIAL,
        };
    }

    /** Simpan/ubah hasil pemeriksaan ke t_quality_check (+ t_quality_check_item) dengan context_type = Stock. */
    private function saveInspection(Request $request, Stock $stock): void
    {
        $tests = (array) $request->input('tests', []);

        // Tanpa isian pemeriksaan (alur lama) dan belum pernah disimpan: jangan buat record / nomor QC.
        $filled = collect($tests)->flatten()->filter(fn ($v) => trim((string) $v) !== '')->isNotEmpty()
            || trim((string) $request->input('kesimpulan')) !== '';
        if (! $filled && ! $stock->qcInspection()->exists()) {
            return;
        }

        $statusMap = ['Release' => 'diterima', 'Tolak' => 'ditolak', 'Karantina' => 'pending'];
        $name = match ($stock->item_type) {
            'PackagingType' => $stock->packagingType ? \App\Models\PackagingType::formatDisplayName($stock->packagingType) : null,
            default => $stock->ingredientTechnical?->ingredient_name ?? $stock->produk_label,
        };

        // Pengujian yang sudah punya item tersimpan = edit: perbaikan spesifikasi ikut memperbarui spesifikasi masternya.
        $isEdit = (bool) $stock->qcInspection()->first()?->items()->exists();

        DB::transaction(function () use ($request, $stock, $tests, $statusMap, $name, $isEdit) {
            $qc = $stock->qcInspection()->first() ?? new MixingQc([
                'type' => self::inspectionType($stock),
                'context_type' => MixingQc::CONTEXT_STOCK,
                'context_id' => $stock->id,
                'qc_no' => MixingQc::nextStockQcNo(MixingQc::qcLetterForStock($stock)),
            ]);
            // No. QC bisa diedit manual (default otomatis; ganti Type kemasan mengubah huruf lewat pratinjau di form).
            if ($request->filled('qc_no')) {
                $qc->qc_no = trim($request->input('qc_no'));
            } elseif ($stock->item_type === 'PackagingType' && $request->filled('qc_type')) {
                $newLetter = $request->input('qc_type');
                $curLetter = preg_match('/^\d{4}-([PST])/', (string) $qc->qc_no, $mm) ? $mm[1] : null;
                if ($curLetter !== $newLetter) {
                    $qc->qc_no = MixingQc::nextStockQcNo($newLetter);
                }
            }
            $qc->fill([
                'batch_no' => $stock->batch_number,
                'product_name' => $name,
                'quantity_sample' => $request->filled('qty_sampling') ? $request->input('qty_sampling') : $qc->quantity_sample,
                'uom' => $stock->convertedUom?->symbol ?? $stock->uom?->symbol,
                'note' => $request->input('kesimpulan'),  // kolom Keterangan
                'tanggal' => $request->input('tanggal') ?: ($qc->tanggal ?? now()),
                'status' => $statusMap[$request->status] ?? 'pending',
                'checked_by' => Auth::id(),
                'checked_at' => now(),
            ])->save();

            if ($isEdit) {
                $specType = $stock->item_type === 'PackagingType' ? \App\Models\QcSpecification::TYPE_PACKAGING : \App\Models\QcSpecification::TYPE_RAW_MATERIAL;
                $standards = [];
                foreach ($qc->tests() as $i => $tes) {
                    $standards[$tes] = $tests[$i]['spesifikasi'] ?? null;
                }
                \App\Models\QcSpecification::syncStandards($specType, (int) $stock->item_id, null, $standards);
            }

            foreach ($qc->tests() as $i => $tes) {
                // Viskositas: satuan mPa.s tidak disimpan (ditambahkan otomatis saat ditampilkan).
                $standar = MixingQcItem::clean(\App\Support\QcUnit::normalize($tes, $tests[$i]['spesifikasi'] ?? null));
                $hasil = MixingQcItem::clean(\App\Support\QcUnit::normalize($tes, $tests[$i]['hasil'] ?? null));
                $status = in_array($tests[$i]['status'] ?? null, ['sesuai', 'tidak_sesuai'], true) ? $tests[$i]['status'] : null;
                $key = ['quality_check_id' => $qc->id, 'check_point' => $tes];

                // Poin tanpa standar, hasil, dan status tidak disimpan (yang lama ikut dibuang).
                if (MixingQcItem::isBlank($standar, $hasil, $status)) {
                    MixingQcItem::where($key)->delete();
                    continue;
                }
                MixingQcItem::updateOrCreate($key, ['standard' => $standar, 'result' => $hasil, 'status' => $status]);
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
            'photos'           => 'nullable|array|max:10',
            'photos.*'         => 'file|mimes:jpg,jpeg,png,webp|max:5120',
            'tests'            => 'nullable|array',
            'tests.*.spesifikasi' => 'nullable|string|max:255',
            'tests.*.hasil'    => 'nullable|string|max:255',
            'tests.*.status'   => 'nullable|in:sesuai,tidak_sesuai',
            'kesimpulan'       => 'nullable|string',
            'qc_type'          => 'nullable|in:P,S,T',
            'qc_no'            => ['nullable', 'string', 'max:50', \Illuminate\Validation\Rule::unique('t_quality_check', 'qc_no')->ignore($stock->qcInspection()->value('id'))],
            'tanggal'          => 'nullable|date',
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
            // Dipisah dari alur utama: kegagalan simpan lembar tidak boleh membatalkan
            // sampling/status yang sudah diproses (bisa memicu sampling ganda saat disubmit ulang).
            try {
                $this->saveInspection($request, $stock);
            } catch (\Throwable $e) {
                report($e);
            }

            // Foto pengecekan (boleh lebih dari satu)
            foreach ($request->file('photos', []) as $photo) {
                \App\Models\StockQcPhoto::create([
                    'stock_id'   => $stock->id,
                    'file_path'  => $photo->store('qc_photos', 'public'),
                    'created_by' => $userId,
                ]);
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
        abort_unless(auth()->user()->canAny(['qc.bahan-baku.view', 'qc.kemasan.view']), 403);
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
                          $pq->matchesDisplay($search);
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
                        $html .= '<br><small style="color:#999;"><i class="fa fa-flask"></i> Sampling: ' . $samplingQty . ' ' . ($stock->convertedUom?->symbol ?? $uom) . '</small>';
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
                            $pq->matchesDisplay($keyword);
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
