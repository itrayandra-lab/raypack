<?php

namespace App\Http\Controllers\Admin\Qc;

use App\Http\Controllers\Controller;
use App\Fpdf\CoaFinishedGoodsPrintFpdf;
use App\Models\CoaProdukJadi;
use App\Models\MixingQc;
use App\Models\ProductionItem;
use App\Support\CoaTranslation;
use App\Support\QcUnit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Yajra\DataTables\Facades\DataTables;

class CoaProdukJadiController extends Controller
{
    private const PHYSICO_CHEMICAL = [
        'Appearance' => 'Bentuk',
        'Color' => 'Warna',
        'Odor' => 'Bau',
        'Ph' => 'pH',
        'Viscosity' => 'Viscositas',
    ];

    private const MICROBIOLOGY = [
        'As',
        'Cd',
        'Pb',
        'Alt',
        'Kapang Khamir',
        'Staphylococcus aureus',
        'Psedomonas aeruginosa',
        'Candida albicans',
    ];

    public function index(Request $request)
    {
        abort_unless(auth()->user()->can('coa.produkjadi.view'), 403);

        if ($request->ajax()) {
            return $this->jobListDatatable($request);
        }

        $page = 'QC - COA Produk Jadi';
        $counts = $this->jobListCounts();

        return view('pages.admin.qc.coa_produk_jadi.index', compact('page', 'counts'));
    }

    /**
     * Job list COA: batch produksi yang Checking Ruahan-nya berstatus Diterima (sama dengan
     * PPIC > Checking Ruahan), satu baris per no batch, lengkap dengan status COA-nya.
     */
    private function jobListQuery()
    {
        return DB::table('t_production_items as pi')
            ->joinSub(
                DB::table('t_production_items')->whereNotNull('batch_no')->where('batch_no', '!=', '')->selectRaw('MIN(id) as id')->groupBy('batch_no'),
                'm',
                'm.id', '=', 'pi.id'
            )
            ->join('t_production as p', 'pi.production_id', '=', 'p.id')
            ->leftJoin('m_products as prod', 'p.product_id', '=', 'prod.id')
            ->leftJoin('m_brand as b', 'prod.brand_id', '=', 'b.id')
            ->join('t_quality_check as q', function ($j) {
                $j->on('q.batch_no', '=', 'pi.batch_no')->where('q.type', 'BULK')->where('q.status', 'diterima');
            })
            ->leftJoin('users as cu', 'q.checked_by', '=', 'cu.id')
            ->leftJoin('t_coa_finished_goods as coa', 'coa.batch_number', '=', 'pi.batch_no');
    }

    private function jobListCounts(): array
    {
        $all = $this->jobListQuery()->count();
        $done = $this->jobListQuery()->whereNotNull('coa.id')->count();

        return ['draft' => max(0, $all - $done), 'sudah' => $done, 'semua' => $all];
    }

    private function jobListDatatable(Request $request)
    {
        $user = auth()->user();
        $status = $request->get('status', 'draft');

        $query = $this->jobListQuery()->select([
            'pi.id as pi_id',
            'pi.batch_no',
            'prod.name as product_name',
            'b.brand_name',
            'q.qc_no',
            'cu.name as checker_name',
            'coa.id as coa_id',
        ]);

        if ($status === 'draft') {
            $query->whereNull('coa.id');
        } elseif ($status === 'sudah') {
            $query->whereNotNull('coa.id');
        }

        return DataTables::of($query)
            ->addIndexColumn()
            ->filter(function ($q) use ($request) {
                $keyword = trim((string) data_get($request->input('search'), 'value', ''));
                if ($keyword === '') {
                    return;
                }
                $q->where(function ($w) use ($keyword) {
                    $w->where('pi.batch_no', 'like', "%{$keyword}%")
                        ->orWhere('b.brand_name', 'like', "%{$keyword}%")
                        ->orWhere('prod.name', 'like', "%{$keyword}%")
                        ->orWhere('q.qc_no', 'like', "%{$keyword}%");
                });
            })
            ->orderColumn('batch_no', 'pi.batch_no $1')
            ->orderColumn('brand_name', 'b.brand_name $1')
            ->orderColumn('product_name', 'prod.name $1')
            ->addColumn('batch', fn ($r) => '<strong>' . e($r->batch_no) . '</strong>' . ($r->qc_no ? '<br><small class="text-muted">' . e($r->qc_no) . '</small>' : ''))
            ->addColumn('brand', fn ($r) => $r->brand_name ?? '-')
            ->addColumn('product', fn ($r) => $r->product_name ?? '-')
            ->addColumn('qc', fn ($r) => $r->checker_name ?? '-')
            ->addColumn('status_label', fn ($r) => $r->coa_id
                ? '<span class="label label-success">SUDAH ADA COA</span>'
                : '<span class="label label-default">DRAFT</span>')
            ->addColumn('action', function ($r) use ($user) {
                if (! $r->coa_id) {
                    return $user->can('coa.produkjadi.process')
                        ? '<a href="' . route('qc.coa-finished-goods.create', ['batch' => $r->pi_id]) . '" class="btn btn-primary btn-xs"><i class="fa fa-plus"></i> Buat COA</a>'
                        : '<span class="text-muted">-</span>';
                }

                $html = '<div class="btn-group">
                    <button type="button" class="btn btn-primary btn-xs dropdown-toggle" data-toggle="dropdown">
                        <i class="fa fa-cog"></i> Aksi <span class="caret"></span>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-right">
                        <li><a href="' . route('qc.coa-finished-goods.show', $r->coa_id) . '"><i class="fa fa-eye"></i> Lihat</a></li>';
                if ($user->can('coa.produkjadi.process')) {
                    $html .= '<li><a href="' . route('qc.coa-finished-goods.edit', $r->coa_id) . '"><i class="fa fa-edit"></i> Edit</a></li>';
                }
                $html .= '<li><a href="' . route('qc.coa-finished-goods.print', $r->coa_id) . '" target="_blank" rel="noopener"><i class="fa fa-print"></i> Cetak</a></li>';

                return $html . '</ul></div>';
            })
            ->rawColumns(['batch', 'status_label', 'action'])
            ->with('counts', $this->jobListCounts())
            ->make(true);
    }

    public function create()
    {
        abort_unless(auth()->user()->can('coa.produkjadi.process'), 403);

        $page = 'QC - COA Produk Jadi';
        $batches = $this->availableProductionItems();

        // COA dibuat dari job list: batch wajib dipilih lewat ?batch=ID dan harus masih tersedia (Diterima, belum ada COA).
        $selectedBatchRow = $batches->firstWhere('id', (int) request('batch'));
        if (! $selectedBatchRow) {
            return redirect()->route('qc.coa-finished-goods.index')
                ->with('error', 'Pilih batch dari job list untuk membuat COA. Batch tidak ditemukan atau COA-nya sudah dibuat.');
        }

        return view('pages.admin.qc.coa_produk_jadi.form', compact('page', 'selectedBatchRow'));
    }

    public function batchData(ProductionItem $item)
    {
        abort_unless(auth()->user()->can('coa.produkjadi.view'), 403);

        $qc = $this->acceptedRuahanQc($item->batch_no);
        abort_if(! $qc, 404, 'Batch belum memiliki hasil Checking Ruahan berstatus diterima.');

        $batch = DB::table('t_production_items as pi')
            ->join('t_production as p', 'p.id', '=', 'pi.production_id')
            ->leftJoin('t_ppic_material_check as c', 'p.check_id', '=', 'c.id')
            ->leftJoin('m_products as prod', 'prod.id', '=', 'p.product_id')
            ->leftJoin('m_brand as b', 'b.id', '=', 'prod.brand_id')
            ->leftJoin('m_uom as u', function ($join) {
                $join->whereRaw('COALESCE(p.uom_id, c.uom_id) = u.id');
            })
            ->where('pi.id', $item->id)
            ->select([
                'pi.id',
                'pi.batch_no',
                'pi.qty',
                'pi.expired_date',
                'prod.id as product_id',
                'prod.name as product_name',
                'b.brand_name',
                'u.symbol as uom',
            ])
            ->first();

        abort_if(! $batch, 404);
        [$batchQuantity, $batchUom] = $this->productionBatchQuantity($batch->qty, $batch->uom);

        $qcItems = $qc->items->keyBy(fn ($qcItem) => mb_strtolower($qcItem->check_point));
        $parameters = [];
        foreach (self::PHYSICO_CHEMICAL as $label => $sourcePoint) {
            $qcItem = $qcItems->get(mb_strtolower($sourcePoint));
            $parameters[] = [
                'parameter' => $label,
                'specification' => QcUnit::normalize($label, CoaTranslation::toEnglish($label, $qcItem?->standard)),
                'result' => QcUnit::normalize($label, CoaTranslation::toEnglish($label, $qcItem?->result)),
                'remarks' => match ($qcItem?->status) {
                    'sesuai' => 'passed',
                    'tidak_sesuai' => 'failed',
                    default => null,
                },
            ];
        }

        return response()->json([
            'batch' => [
                'production_item_id' => $batch->id,
                'batch_number' => $batch->batch_no,
                'brand_name' => $batch->brand_name,
                'product_name' => $batch->product_name,
                'batch_quantity' => $batchQuantity,
                'uom' => $batchUom,
                'exp_date' => $batch->expired_date ? \Carbon\Carbon::parse($batch->expired_date)->format('F Y') : null,
            ],
            'parameters' => $parameters,
        ]);
    }

    public function store(Request $request)
    {
        abort_unless(auth()->user()->can('coa.produkjadi.process'), 403);

        $validated = $request->validate($this->validationRules());

        $coa = DB::transaction(function () use ($request, $validated) {
            $item = ProductionItem::query()->lockForUpdate()->findOrFail($validated['production_item_id']);

            if (CoaProdukJadi::where('batch_number', $item->batch_no)->exists()) {
                abort(409, 'COA untuk batch ini sudah dibuat.');
            }

            $qc = $this->acceptedRuahanQc($item->batch_no);
            abort_if(! $qc, 422, 'Batch belum memiliki hasil Checking Ruahan berstatus diterima.');

            $batch = DB::table('t_production_items as pi')
                ->join('t_production as p', 'p.id', '=', 'pi.production_id')
                ->leftJoin('t_ppic_material_check as c', 'p.check_id', '=', 'c.id')
                ->leftJoin('m_products as prod', 'prod.id', '=', 'p.product_id')
                ->leftJoin('m_brand as b', 'b.id', '=', 'prod.brand_id')
                ->leftJoin('m_uom as u', function ($join) {
                    $join->whereRaw('COALESCE(p.uom_id, c.uom_id) = u.id');
                })
                ->where('pi.id', $item->id)
                ->select([
                    'p.product_id',
                    'prod.name as product_name',
                    'b.brand_name',
                    'pi.qty',
                    'pi.expired_date',
                    'u.symbol as uom',
                ])
                ->first();
            [$batchQuantity, $batchUom] = $this->productionBatchQuantity($batch->qty, $batch->uom);

            $coa = CoaProdukJadi::create([
                'production_item_id' => $item->id,
                'product_id' => $batch->product_id,
                'brand_name' => $batch->brand_name,
                'product_name' => $batch->product_name ?? '-',
                'manufacturing_date' => $validated['manufacturing_date'],
                'batch_number' => $item->batch_no,
                'lot_number' => $validated['lot_number'] ?? null,
                'batch_quantity' => $batchQuantity,
                'uom' => $batchUom,
                'exp_date' => $batch->expired_date,
                'filling_date' => $validated['filling_date'],
                'created_by' => auth()->id(),
                'updated_by' => auth()->id(),
            ]);

            // Specification / Results / Remarks: nilai dari form (bisa diedit); bila tidak terkirim pakai hasil Checking Ruahan.
            $submittedPhysical = $request->input('physical', []);
            $qcItems = $qc->items->keyBy(fn ($qcItem) => mb_strtolower($qcItem->check_point));
            $i = 0;
            foreach (self::PHYSICO_CHEMICAL as $label => $sourcePoint) {
                $qcItem = $qcItems->get(mb_strtolower($sourcePoint));
                $default = [
                    'specification' => QcUnit::normalize($label, CoaTranslation::toEnglish($label, $qcItem?->standard)),
                    'result' => QcUnit::normalize($label, CoaTranslation::toEnglish($label, $qcItem?->result)),
                    'remarks' => match ($qcItem?->status) {
                        'sesuai' => 'passed',
                        'tidak_sesuai' => 'failed',
                        default => null,
                    },
                ];
                $coa->items()->create([
                    'section' => 'physico_chemical',
                    'parameter' => $label,
                ] + $this->physicalValues($submittedPhysical[$i] ?? null, $default, $label));
                $i++;
            }

            $this->saveMicrobiologyItems($coa, $request->input('microbiology', []));

            return $coa;
        });

        return redirect()->route('qc.coa-finished-goods.show', $coa)
            ->with('success', 'COA produk jadi berhasil disimpan.');
    }

    public function show(CoaProdukJadi $coaProdukJadi)
    {
        abort_unless(auth()->user()->can('coa.produkjadi.view'), 403);

        $coa = $coaProdukJadi->load('items');
        $page = 'QC - COA Produk Jadi';

        return view('pages.admin.qc.coa_produk_jadi.show', compact('page', 'coa'));
    }

    public function print(Request $request, CoaProdukJadi $coaProdukJadi)
    {
        abort_unless(auth()->user()->can('coa.produkjadi.view'), 403);

        $coa = $coaProdukJadi->load(['items', 'creator']);

        $kop = strtolower((string) $request->query('kop', 'lca'));
        if (!in_array($kop, ['lca', 'dia'], true)) {
            $kop = 'lca';
        }

        $checkedBy = $coa->creator?->name;
        if (!$checkedBy) {
            $checkedBy = $this->acceptedRuahanQc($coa->batch_number)?->checker?->name ?? '-';
        }

        $pdf = new CoaFinishedGoodsPrintFpdf($coa, $kop, [
            'checked_by' => $checkedBy,
            'checked_qr' => route('qc.coa-finished-goods.show', $coa) . '?sign=checked-by',
            'approved_qr' => route('qc.coa-finished-goods.show', $coa) . '?sign=approved-by',
        ]);
        $output = $pdf->build();

        return response($output)
            ->header('Content-Type', 'application/pdf')
            ->header('Content-Disposition', 'inline; filename="' . $pdf->getFilename() . '"');
    }

    public function edit(CoaProdukJadi $coaProdukJadi)
    {
        abort_unless(auth()->user()->can('coa.produkjadi.process'), 403);

        $page = 'QC - COA Produk Jadi';
        $coa = $coaProdukJadi->load('items');

        return view('pages.admin.qc.coa_produk_jadi.form', compact('page', 'coa'));
    }

    public function update(Request $request, CoaProdukJadi $coaProdukJadi)
    {
        abort_unless(auth()->user()->can('coa.produkjadi.process'), 403);

        $validated = $request->validate($this->validationRules(false));

        DB::transaction(function () use ($request, $validated, $coaProdukJadi) {
            $coaProdukJadi->update([
                'manufacturing_date' => $validated['manufacturing_date'],
                'lot_number' => $validated['lot_number'] ?? null,
                'filling_date' => $validated['filling_date'],
                'updated_by' => auth()->id(),
            ]);

            $this->savePhysicalItems($coaProdukJadi, $request->input('physical', []));
            $this->saveMicrobiologyItems($coaProdukJadi, $request->input('microbiology', []));
        });

        return redirect()->route('qc.coa-finished-goods.show', $coaProdukJadi)
            ->with('success', 'COA produk jadi berhasil diperbarui.');
    }

    private function availableProductionItems()
    {
        return DB::table('t_production_items as pi')
            ->join('t_production as p', 'p.id', '=', 'pi.production_id')
            ->leftJoin('m_products as prod', 'prod.id', '=', 'p.product_id')
            ->leftJoin('m_brand as b', 'b.id', '=', 'prod.brand_id')
            ->whereExists(function ($query) {
                $query->selectRaw('1')
                    ->from('t_quality_check as qc')
                    ->where('qc.type', 'BULK')
                    ->whereColumn('qc.batch_no', 'pi.batch_no')
                    ->where('qc.status', 'diterima');
            })
            ->whereNotExists(function ($query) {
                $query->selectRaw('1')
                    ->from('t_coa_finished_goods as coa')
                ->whereColumn('coa.batch_number', 'pi.batch_no');
            })
            ->select([
                'pi.id',
                'pi.batch_no',
                'prod.name as product_name',
                'b.brand_name',
            ])
            ->orderByDesc('pi.created_at')
            ->get();
    }

    private function acceptedRuahanQc(string $batchNumber): ?MixingQc
    {
        return MixingQc::query()
            ->with('items')
            ->where('type', 'BULK')
            ->where('batch_no', $batchNumber)
            ->where('status', 'diterima')
            ->orderByDesc('qc_round')
            ->orderByDesc('id')
            ->first();
    }

    private function productionBatchQuantity(float|string|null $quantity, ?string $uom): array
    {
        $quantity = (float) ($quantity ?? 0);
        $uom = $uom ?: 'gr';

        if (in_array($uom, ['kg', 'L'], true)) {
            return [$quantity, $uom];
        }

        return [$quantity * 1000, 'gr'];
    }

    private function validationRules(bool $requiresProductionItem = true): array
    {
        $rules = [
            'manufacturing_date' => ['required', 'date_format:Y-m-d'],
            'lot_number' => ['nullable', 'string', 'max:100'],
            'filling_date' => ['required', 'date_format:Y-m-d'],
            'microbiology' => ['required', 'array'],
            'physical' => ['nullable', 'array'],
        ];

        foreach (array_keys(array_values(self::PHYSICO_CHEMICAL)) as $index) {
            $rules["physical.{$index}.specification"] = ['nullable', 'string', 'max:255'];
            $rules["physical.{$index}.result"] = ['nullable', 'string', 'max:255'];
            $rules["physical.{$index}.remarks"] = ['nullable', 'string', 'max:255'];
        }

        if ($requiresProductionItem) {
            $rules['production_item_id'] = ['required', 'integer', Rule::exists('t_production_items', 'id')];
        }

        foreach (self::MICROBIOLOGY as $index => $parameter) {
            $rules["microbiology.{$index}.result"] = ['nullable', 'string', 'max:255'];
            $rules["microbiology.{$index}.remarks"] = ['nullable', 'string', 'max:255'];
        }

        return $rules;
    }

    /** Nilai kiriman form (kosong -> null); bila baris tidak dikirim, pakai nilai bawaan. */
    private function physicalValues(?array $submitted, array $default, string $label = ''): array
    {
        if ($submitted === null) {
            return $default;
        }

        // Viscosity: satuan mPa.s tidak disimpan (ditambahkan otomatis saat ditampilkan).
        $clean = function ($v) use ($label) {
            $v = QcUnit::normalize($label, $v === null ? null : (string) $v);

            return ($v === null || trim($v) === '') ? null : trim($v);
        };

        return [
            'specification' => $clean($submitted['specification'] ?? null),
            'result' => $clean($submitted['result'] ?? null),
            'remarks' => $clean($submitted['remarks'] ?? null),
        ];
    }

    /** Simpan Specification / Results / Remarks parameter fisikokimia dari form edit. */
    private function savePhysicalItems(CoaProdukJadi $coa, array $submittedItems): void
    {
        $i = 0;
        foreach (array_keys(self::PHYSICO_CHEMICAL) as $label) {
            if (isset($submittedItems[$i]) && is_array($submittedItems[$i])) {
                $coa->items()->updateOrCreate(
                    ['section' => 'physico_chemical', 'parameter' => $label],
                    $this->physicalValues($submittedItems[$i], [], $label)
                );
            }
            $i++;
        }
    }

    private function saveMicrobiologyItems(CoaProdukJadi $coa, array $submittedItems): void
    {
        foreach (self::MICROBIOLOGY as $index => $parameter) {
            $data = $submittedItems[$index] ?? [];
            $coa->items()->updateOrCreate(
                ['section' => 'microbiology', 'parameter' => $parameter],
                [
                    'specification' => null,
                    'result' => $data['result'] ?? null,
                    'remarks' => $data['remarks'] ?? null,
                ]
            );
        }
    }
}
