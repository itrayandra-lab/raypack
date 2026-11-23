<?php

namespace App\Http\Controllers\Admin\Qc;

use App\Http\Controllers\Controller;
use App\Fpdf\CoaFinishedGoodsPrintFpdf;
use App\Models\CoaProdukJadi;
use App\Models\MixingQc;
use App\Models\ProductionItem;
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
            $query = CoaProdukJadi::query()->with('creator')->orderByDesc('created_at');

            return DataTables::of($query)
                ->addIndexColumn()
                ->addColumn('batch', fn ($r) => '<strong>' . e($r->batch_number) . '</strong>')
                ->addColumn('brand', fn ($r) => e($r->brand_name ?? '-'))
                ->addColumn('product', fn ($r) => e($r->product_name))
                ->addColumn('qc', fn ($r) => e($r->creator?->name ?? '-'))
                ->addColumn('action', function ($r) {
                    $btn = '<a href="' . route('qc.coa-finished-goods.show', $r) . '" class="btn btn-info btn-xs"><i class="fa fa-eye"></i> Lihat</a> ';
                    if (auth()->user()->can('coa.produkjadi.process')) {
                        $btn .= '<a href="' . route('qc.coa-finished-goods.edit', $r) . '" class="btn btn-warning btn-xs"><i class="fa fa-edit"></i> Edit</a> ';
                    }
                    $btn .= '<a href="' . route('qc.coa-finished-goods.print', $r) . '" class="btn btn-default btn-xs" target="_blank"><i class="fa fa-print"></i> Cetak</a>';

                    return $btn;
                })
                ->filterColumn('qc', function ($query, $keyword) {
                    $query->whereHas('creator', fn ($q) => $q->where('name', 'like', "%{$keyword}%"));
                })
                ->rawColumns(['batch', 'action'])
                ->make(true);
        }

        $page = 'QC - COA Produk Jadi';

        return view('pages.admin.qc.coa_produk_jadi.index', compact('page'));
    }

    public function create()
    {
        abort_unless(auth()->user()->can('coa.produkjadi.process'), 403);

        $page = 'QC - COA Produk Jadi';
        $batches = $this->availableProductionItems();

        return view('pages.admin.qc.coa_produk_jadi.form', compact('page', 'batches'));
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

        $qcItems = $qc->items->keyBy(fn ($qcItem) => mb_strtolower($qcItem->point_pengecekan));
        $parameters = [];
        foreach (self::PHYSICO_CHEMICAL as $label => $sourcePoint) {
            $qcItem = $qcItems->get(mb_strtolower($sourcePoint));
            $parameters[] = [
                'parameter' => $label,
                'specification' => $qcItem?->standar,
                'result' => $qcItem?->hasil,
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

            $qcItems = $qc->items->keyBy(fn ($qcItem) => mb_strtolower($qcItem->point_pengecekan));
            foreach (self::PHYSICO_CHEMICAL as $label => $sourcePoint) {
                $qcItem = $qcItems->get(mb_strtolower($sourcePoint));
                $coa->items()->create([
                    'section' => 'physico_chemical',
                    'parameter' => $label,
                    'specification' => $qcItem?->standar,
                    'result' => $qcItem?->hasil,
                    'remarks' => match ($qcItem?->status) {
                        'sesuai' => 'passed',
                        'tidak_sesuai' => 'failed',
                        default => null,
                    },
                ]);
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
                    ->from('t_coa_produk_jadi as coa')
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
        ];

        if ($requiresProductionItem) {
            $rules['production_item_id'] = ['required', 'integer', Rule::exists('t_production_items', 'id')];
        }

        foreach (self::MICROBIOLOGY as $index => $parameter) {
            $rules["microbiology.{$index}.result"] = ['nullable', 'string', 'max:255'];
            $rules["microbiology.{$index}.remarks"] = ['nullable', 'string', 'max:255'];
        }

        return $rules;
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
