<?php

namespace App\Http\Controllers\Admin\Costing;

use App\Http\Controllers\Controller;
use App\Models\Converter;
use App\Models\Customer;
use App\Models\CostingParameter;
use App\Models\Formula;
use App\Models\HppCalculation;
use App\Models\IngredientsTechnical;
use App\Models\Price;
use App\Services\HppCalculator;
use App\Services\HppQuotationCalculator;
use Codedge\Fpdf\Fpdf\Fpdf;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Yajra\DataTables\Facades\DataTables;

class HppCalculationController extends Controller
{
    /** Nilai default kolom Keterangan pada Rincian Harga per MOQ. */
    public const DEFAULT_KETERANGAN = 'bulk, filling, pack, labeling, inject BN ED, shrink, master box';

    public function index(Request $request)
    {
        abort_unless(
            auth()->user()->can('view hpp calculations') || auth()->user()->can('create hpp calculations'),
            403
        );

        if ($request->ajax()) {
            $query = HppCalculation::query()
                ->select('t_hpp_calculations.*')
                ->with(['formula']);

            if (!$request->filled('order.0.column')) {
                $query->orderByDesc('t_hpp_calculations.created_at')->orderByDesc('t_hpp_calculations.id');
            }

            $formatNumber = fn ($value) => rtrim(rtrim(number_format((float) $value, 4, ',', '.'), '0'), ',');
            $user = auth()->user();

            return DataTables::eloquent($query)
                ->filter(function ($instance) use ($request) {
                    $search = $request->input('search.value');

                    if (blank($search)) {
                        return;
                    }

                    $instance->where(function ($q) use ($search) {
                        $q->where('t_hpp_calculations.hpp_no', 'like', "%{$search}%")
                            ->orWhere('t_hpp_calculations.formula_number', 'like', "%{$search}%")
                            ->orWhereHas('formula', fn ($f) => $f->where('product_name', 'like', "%{$search}%"));
                    });
                })
                ->addIndexColumn()
                ->addColumn('hpp_no_display', fn ($c) => e($c->hpp_no ?? '-'))
                ->addColumn('product_name', fn ($c) => e($c->formula?->product_name ?? '-'))
                ->addColumn('price_display', fn ($c) => 'Rp ' . $formatNumber($c->final_price_per_gram))
                ->addColumn('status_label', fn ($c) => $c->is_locked
                    ? '<span class="label label-danger">Terkunci</span>'
                    : ($c->status === 'approved'
                        ? '<span class="label label-success">Disetujui</span>'
                        : '<span class="label label-warning">Draft</span>'))
                ->addColumn('tanggal', fn ($c) => $c->created_at->format('d/m/Y'))
                ->addColumn('action', function ($c) use ($user) {
                    $html = '<div class="btn-group"><a class="btn btn-info btn-xs" href="' . route('costing.hpp-calculations.show', $c) . '">Detail</a>';
                    if ($user->can('edit hpp calculations')) {
                        $html .= '<a class="btn btn-warning btn-xs" href="' . route('costing.hpp-calculations.edit', $c) . '" title="Edit"><i class="fa fa-edit"></i></a>';
                    }
                    if ($user->can('delete hpp calculations')) {
                        $html .= '<form method="POST" action="' . route('costing.hpp-calculations.destroy', $c) . '" style="display:inline" class="hpp-delete-form">'
                            . csrf_field() . method_field('DELETE')
                            . '<button class="btn btn-danger btn-xs" type="submit" title="Hapus"><i class="fa fa-trash"></i></button></form>';
                    }

                    return $html . '</div>';
                })
                ->rawColumns(['status_label', 'action'])
                ->make(true);
        }

        return view('pages.admin.costing.history.index', [
            'page' => 'Perhitungan HPP',
        ]);
    }

    public function create(Request $request, ?HppCalculation $hppCalculation = null)
    {
        abort_unless(
            auth()->user()->can($hppCalculation ? 'edit hpp calculations' : 'create hpp calculations'),
            403
        );
        $hppCalculation?->load(['items', 'formula.customer', 'quotationRows', 'quotationExtraCosts']);

        $quotationCalculator = app(HppQuotationCalculator::class);
        $operationalCosts = $quotationCalculator->operationalCosts();

        $materialRows = IngredientsTechnical::with(['ingredientMaster', 'supplier'])->orderBy('ingredient_name')->get();
        $priceRows = Price::query()
            ->where('context_type', IngredientsTechnical::class)
            ->whereIn('context_id', $materialRows->pluck('id'))
            ->where('status', 'active')
            ->orderBy('start_qty')
            ->get()
            ->groupBy('context_id')
            ->map(fn ($prices) => $prices->first());
        $exchangeRates = $this->activeExchangeRates();

        $materials = $materialRows->map(function ($material) use ($priceRows, $exchangeRates) {
            $price = $priceRows->get($material->id);

            return [
                'id' => $material->id,
                'name' => $material->ingredient_name,
                'master_id' => $material->ingredient_master_id,
                'supplier_id' => $material->supplier_id,
                'supplier' => $material->supplier?->supplier_name,
                'price_per_kg' => $this->priceInIdr($price, $exchangeRates),
                'has_price' => $price !== null,
            ];
        })->values();

        $vatParameter = $this->activeParameter('VAT_HPP');
        $additionParameter = $this->activeParameter('DEFAULT_ADDITION');
        $selectedFormula = $hppCalculation
            ? $hppCalculation->formula
            : ($request->filled('formula_id')
                ? Formula::select('id', 'formula_no', 'product_name')->find($request->input('formula_id'))
                : null);

        return view('pages.admin.costing.formula-costing.create', [
            'page' => $hppCalculation ? 'Edit HPP' : 'Hitung HPP',
            'selectedFormula' => $selectedFormula,
            'editingCalculation' => $hppCalculation,
            'revisionDefaults' => $hppCalculation ? [
                'customer_id' => $selectedFormula?->customer_id,
                'customer_text' => $selectedFormula?->customer
                    ? trim(($selectedFormula->customer->greeting ? $selectedFormula->customer->greeting.' ' : '').$selectedFormula->customer->nama_customer)
                    : null,
                'product_name' => $selectedFormula?->product_name,
                'formulator' => auth()->user()->name,
            ] : null,
            'initialItems' => $hppCalculation
                ? $hppCalculation->items->map(function ($item) use ($materialRows) {
                    $material = $materialRows->firstWhere('id', $item->raw_material_id);

                    return [
                        'existing_item_id' => $item->id,
                        'raw_material_id' => $item->raw_material_id,
                        'master_id' => $material?->ingredient_master_id,
                        'name' => $item->raw_material_name,
                        'supplier' => $item->supplier_name,
                        'percentage' => (float) $item->percentage,
                        'price_per_kg' => (float) $item->price_per_kg,
                        'keep_snapshot_price' => true,
                    ];
                })->values()
                : [],
            'materials' => $materials,
            'vatStatus' => $hppCalculation?->vat_status ?? 'vat',
            'vatPercentage' => (float) ($hppCalculation?->vat_percentage
                ?? $vatParameter?->value
                ?? (CostingParameter::query()->where('code', 'VAT_HPP')->exists() ? 0 : 11)),
            'defaultAdditionInput' => $hppCalculation?->addition_input ?? $additionParameter?->value_text ?? '1',
            'quotationNo' => $hppCalculation
                ? ($hppCalculation->quotation_no ?? '-')
                : $this->nextQuotationNumber(),
            'hppNo' => $hppCalculation?->hpp_no ?? HppCalculation::previewHppNo(),
            'quotationVatStatus' => $hppCalculation?->quotation_vat_status ?? 'non_vat',
            'quotationLossValue' => (float) ($hppCalculation?->quotationRows->first()?->loss_value ?? HppQuotationCalculator::NETTO_DIVISOR),
            'quotationVatPercentage' => (float) ($hppCalculation?->quotation_vat_percentage
                ?? $this->activeParameter('VAT_QUOTATION')?->value
                ?? 11),
            'initialQuotationExtras' => $hppCalculation
                ? $hppCalculation->quotationExtraCosts->map(fn ($extra) => [
                    'name' => $extra->name,
                    'price' => (float) $extra->price,
                    'qty' => (float) $extra->qty,
                    'netto_ml' => (float) $extra->netto_ml,
                ])->values()
                : [],
            'quotationMoqs' => $quotationCalculator->moqs($operationalCosts),
            'quotationCostNames' => $operationalCosts->pluck('name')->unique()->values(),
            'quotationCosts' => $operationalCosts->map(fn ($cost) => [
                'moq' => (float) $cost->basis_quantity,
                'name' => $cost->name,
                'value' => (float) $cost->value,
                'stage' => $cost->application_stage,
            ])->values(),
            'initialQuotationRows' => $hppCalculation
                ? $hppCalculation->quotationRows->map(fn ($row) => [
                    'moq' => (float) $row->moq,
                    'netto_ml' => (float) $row->netto_ml,
                    'keterangan' => $row->keterangan ?: self::DEFAULT_KETERANGAN,
                ])->values()
                : [],
            'canOverridePrice' => auth()->user()->can('override hpp prices'),
        ]);
    }

    public function searchFormulas(Request $request)
    {
        abort_unless(auth()->user()->can('create hpp calculations'), 403);

        $validated = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'page' => ['nullable', 'integer', 'min:1'],
        ]);
        $page = (int) ($validated['page'] ?? 1);
        $term = trim($validated['q'] ?? '');
        $formulas = Formula::query()
            ->select('id', 'formula_no', 'product_name')
            ->when($term !== '', function ($query) use ($term) {
                $query->where(function ($formulaQuery) use ($term) {
                    $formulaQuery->where('formula_no', 'like', "%{$term}%")
                        ->orWhere('product_name', 'like', "%{$term}%");
                });
            })
            ->orderByDesc('id')
            ->offset(($page - 1) * 20)
            ->limit(21)
            ->get();
        $hasMore = $formulas->count() > 20;
        $results = $formulas
            ->take(20)
            ->map(fn ($formula) => [
                'id' => $formula->id,
                'text' => $formula->formula_no.($formula->product_name ? ' - '.$formula->product_name : ''),
            ])->values();

        return response()->json([
            'results' => $results,
            'pagination' => ['more' => $hasMore],
        ]);
    }

    public function searchCustomers(Request $request)
    {
        abort_unless(auth()->user()->canAny(['create hpp calculations', 'edit hpp calculations']), 403);

        $validated = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'page' => ['nullable', 'integer', 'min:1'],
        ]);
        $page = (int) ($validated['page'] ?? 1);
        $term = trim($validated['q'] ?? '');

        $customers = Customer::query()
            ->select('id', 'greeting', 'nama_customer', 'code_cust')
            ->when($term !== '', function ($query) use ($term) {
                $query->where(function ($customerQuery) use ($term) {
                    $customerQuery->where('nama_customer', 'like', "%{$term}%")
                        ->orWhere('code_cust', 'like', "%{$term}%");
                });
            })
            ->orderBy('nama_customer')
            ->offset(($page - 1) * 20)
            ->limit(21)
            ->get();

        $hasMore = $customers->count() > 20;
        $results = $customers
            ->take(20)
            ->map(fn (Customer $customer) => [
                'id' => $customer->id,
                'text' => trim(($customer->greeting ? $customer->greeting.' ' : '').$customer->nama_customer),
            ])->values();

        return response()->json([
            'results' => $results,
            'pagination' => ['more' => $hasMore],
        ]);
    }

    public function formulaItems(Formula $formula)
    {
        abort_unless(auth()->user()->can('create hpp calculations'), 403);

        $formula->load(['details.ingredientMaster', 'details.supplier']);
        $materialIds = $formula->details->pluck('ingredient_master_id')->filter()->unique();
        $technical = IngredientsTechnical::query()
            ->whereIn('ingredient_master_id', $materialIds)
            ->get()
            ->groupBy('ingredient_master_id');

        $technicalIds = $technical->flatten()->pluck('id');
        $prices = Price::query()
            ->where('context_type', IngredientsTechnical::class)
            ->whereIn('context_id', $technicalIds)
            ->where('status', 'active')
            ->orderBy('start_qty')
            ->get()
            ->groupBy('context_id')
            ->map(fn ($rows) => $rows->first());
        $exchangeRates = $this->activeExchangeRates();

        $items = $formula->details->map(function ($detail) use ($technical, $prices, $exchangeRates) {
            $candidates = $technical->get($detail->ingredient_master_id, collect());
            $material = $detail->supplier_id
                ? $candidates->firstWhere('supplier_id', $detail->supplier_id)
                : $candidates->first();

            return [
                'formula_detail_id' => $detail->id,
                'raw_material_id' => $material?->id,
                'master_id' => $detail->ingredient_master_id,
                'name' => $material?->ingredient_name ?? $detail->ingredientMaster?->name ?? 'Bahan tidak ditemukan',
                'supplier_id' => $material?->supplier_id ?? $detail->supplier_id,
                'percentage' => (float) $detail->percentage,
                'price_per_kg' => $material && $prices->has($material->id)
                    ? $this->priceInIdr($prices->get($material->id), $exchangeRates)
                    : 0,
                'has_price' => $material !== null && $prices->has($material->id),
            ];
        })->values();

        return response()->json(['items' => $items]);
    }

    public function store(Request $request)
    {
        return $this->saveCalculation($request);
    }

    public function update(Request $request, HppCalculation $hppCalculation)
    {
        return $this->saveCalculation($request, $hppCalculation);
    }

    private function saveCalculation(Request $request, ?HppCalculation $existing = null)
    {
        abort_unless(
            $request->user()->can($existing ? 'edit hpp calculations' : 'create hpp calculations'),
            403
        );

        // HPP yang sudah dipakai quotation yang di-ACC tidak boleh diubah; revisi harus memakai salinan.
        if ($existing && $existing->is_locked) {
            $message = "{$existing->hpp_no} sudah terkunci karena dipakai quotation yang disetujui. Buat revisi quotation untuk mengubah HPP.";
            if ($request->expectsJson()) {
                return response()->json(['message' => $message], 422);
            }

            return back()->withErrors(['items' => $message]);
        }

        $canOverride = $request->user()->can('override hpp prices');
        $validated = $request->validate([
            'formula_id' => $existing
                ? ['nullable', 'integer']
                : ['required', 'integer', 'exists:t_formula,id'],
            'vat_status' => ['required', 'in:vat,non_vat'],
            'vat_percentage' => ['required', 'numeric', 'min:0', 'max:100'],
            'addition_input' => ['required', 'string', 'max:50'],
            'items' => ['required', 'array', 'min:1', 'max:200'],
            'items.*.existing_item_id' => ['nullable', 'integer', 'exists:t_hpp_calculation_items,id'],
            'items.*.formula_detail_id' => ['nullable', 'integer', 'exists:t_formula_detail,id'],
            'items.*.raw_material_id' => ['nullable', 'integer', 'exists:m_ingredients_technical,id'],
            'items.*.master_id' => ['nullable', 'integer', 'exists:m_ingredient_master,id'],
            'items.*.percentage' => ['required', 'numeric', 'min:0', 'max:100'],
            'items.*.price_per_kg' => ['nullable', 'numeric', 'min:0'],
            'quotation_rows' => ['nullable', 'array', 'max:200'],
            'quotation_rows.*.moq' => ['required', 'numeric', 'min:0'],
            'quotation_rows.*.netto_ml' => ['required', 'numeric', 'min:0'],
            'quotation_rows.*.keterangan' => ['nullable', 'string', 'max:500'],
            'quotation_vat_status' => ['required', 'in:vat,non_vat'],
            'quotation_loss_value' => ['required', 'numeric', 'gt:0', 'max:999999'],
            'quotation_extra_costs' => ['nullable', 'array', 'max:50'],
            'quotation_extra_costs.*.name' => ['required', 'string', 'max:100'],
            'quotation_extra_costs.*.price' => ['required', 'numeric', 'min:0'],
            'quotation_extra_costs.*.qty' => ['nullable', 'numeric', 'min:0'],
            'quotation_extra_costs.*.netto_ml' => ['required', 'numeric', 'min:0'],
            // Hanya dipakai saat edit: data formulasi trial baru hasil revisi.
            'customer_id' => ['nullable', 'integer', 'exists:m_customer,id'],
            'product_name' => ['nullable', 'string', 'max:255'],
        ]);

        try {
            $addition = HppCalculator::parseAddition($validated['addition_input']);
        } catch (\InvalidArgumentException $exception) {
            throw ValidationException::withMessages(['addition_input' => $exception->getMessage()]);
        }

        $formula = $existing
            ? $existing->formula()->with(['details.ingredientMaster', 'details.supplier'])->first()
            : Formula::with(['details.ingredientMaster', 'details.supplier'])->findOrFail($validated['formula_id']);
        $formulaDetails = $formula?->details->keyBy('id') ?? collect();
        $existingItems = $existing?->items()->get()->keyBy('id') ?? collect();
        $materials = IngredientsTechnical::with('supplier')
            ->whereIn('id', collect($validated['items'])->pluck('raw_material_id')->filter()->unique())
            ->get()
            ->keyBy('id');
        $prices = Price::query()
            ->where('context_type', IngredientsTechnical::class)
            ->whereIn('context_id', $materials->keys())
            ->where('status', 'active')
            ->orderBy('start_qty')
            ->get()
            ->groupBy('context_id')
            ->map(fn ($rows) => $rows->first());

        $exchangeRates = $this->activeExchangeRates();
        $snapshotItems = [];
        $trialDetails = [];
        foreach ($validated['items'] as $index => $item) {
            $material = ! empty($item['raw_material_id'])
                ? $materials->get($item['raw_material_id'])
                : null;
            $formulaDetail = ! empty($item['formula_detail_id'])
                ? $formulaDetails->get($item['formula_detail_id'])
                : null;
            $existingItem = ! empty($item['existing_item_id'])
                ? $existingItems->get($item['existing_item_id'])
                : null;

            if (! empty($item['formula_detail_id']) && ! $formulaDetail) {
                throw ValidationException::withMessages([
                    "items.{$index}.formula_detail_id" => 'Komposisi yang dikirim tidak sesuai dengan formulasi terpilih.',
                ]);
            }

            if (! empty($item['existing_item_id']) && ! $existingItem) {
                throw ValidationException::withMessages([
                    "items.{$index}.existing_item_id" => 'Rincian bahan tidak termasuk dalam perhitungan ini.',
                ]);
            }

            if (! $material && ! $formulaDetail && ! $existingItem) {
                throw ValidationException::withMessages([
                    "items.{$index}.raw_material_id" => 'Pilih bahan baku atau muat komposisi dari formulasi.',
                ]);
            }
            if ($formulaDetail && $material
                && (int) $formulaDetail->ingredient_master_id !== (int) $material->ingredient_master_id) {
                throw ValidationException::withMessages([
                    "items.{$index}.raw_material_id" => 'Bahan baku tidak sesuai dengan bahan pada formulasi.',
                ]);
            }

            $masterPrice = $material ? $prices->get($material->id) : null;
            $submittedPrice = isset($item['price_per_kg']) ? (float) $item['price_per_kg'] : null;
            $masterPriceValue = $this->priceInIdr($masterPrice, $exchangeRates) ?? 0.0;
            $preserveSnapshotPrice = $existingItem
                && (! $material || (int) $existingItem->raw_material_id === (int) $material->id);
            if (! $canOverride && $preserveSnapshotPrice && $submittedPrice !== null
                && abs($submittedPrice - (float) $existingItem->price_per_kg) > 0.0001) {
                throw ValidationException::withMessages([
                    "items.{$index}.price_per_kg" => 'Harga snapshot hanya dapat diubah oleh pengguna dengan izin override harga HPP.',
                ]);
            }
            if (! $canOverride && ! $preserveSnapshotPrice && $masterPrice && $submittedPrice !== null
                && abs($submittedPrice - $masterPriceValue) > 0.0001) {
                throw ValidationException::withMessages([
                    "items.{$index}.price_per_kg" => 'Harga bahan berubah. Muat ulang formula sebelum menyimpan.',
                ]);
            }

            $pricePerKg = $canOverride && $submittedPrice !== null
                ? $submittedPrice
                : ($preserveSnapshotPrice
                    ? (float) $existingItem->price_per_kg
                    : $masterPriceValue);
            $ingredientName = $material?->ingredient_name
                ?? $formulaDetail?->ingredientMaster?->name
                ?? $existingItem?->raw_material_name;
            $supplierId = $material?->supplier_id
                ?? $formulaDetail?->supplier_id
                ?? $existingItem?->supplier_id;
            $supplierName = $material?->supplier?->supplier_name
                ?? $formulaDetail?->supplier?->supplier_name
                ?? $existingItem?->supplier_name;

            $masterId = $material?->ingredient_master_id
                ?? $formulaDetail?->ingredient_master_id
                ?? ($item['master_id'] ?? null);
            if ($existing && ! $masterId) {
                $masterId = $formula?->details
                    ->first(fn ($detail) => $detail->ingredientMaster?->name === $ingredientName)
                    ?->ingredient_master_id;
            }
            if ($existing && ! $masterId) {
                throw ValidationException::withMessages([
                    "items.{$index}.raw_material_id" => 'Bahan baku belum terhubung ke master bahan. Pilih bahan baku dari daftar.',
                ]);
            }
            $trialDetails[] = [
                'ingredient_master_id' => $masterId,
                'supplier_id' => $supplierId,
                'percentage' => (float) $item['percentage'],
            ];

            $pricePerGram = ceil($pricePerKg / 1000);
            $snapshotItems[] = [
                'raw_material_id' => $material?->id,
                'supplier_id' => $supplierId,
                'raw_material_name' => $ingredientName ?? 'Bahan baku tidak diketahui',
                'supplier_name' => $supplierName,
                'percentage' => (float) $item['percentage'],
                'price_per_kg' => $pricePerKg,
                'price_per_gram' => $pricePerGram,
                'total_price' => round(((float) $item['percentage'] / 100) * $pricePerGram, 2),
            ];
        }

        // Revisi (formulasi + HPP baru) hanya jika komposisi berubah: bahan, persentase, atau jumlah baris.
        $compositionChanged = false;
        if ($existing) {
            $submittedIds = collect($validated['items'])->pluck('existing_item_id')->filter();
            $compositionChanged = count($validated['items']) !== $existingItems->count()
                || $submittedIds->unique()->count() !== $existingItems->count();
            if (! $compositionChanged) {
                foreach ($validated['items'] as $item) {
                    $current = $existingItems->get($item['existing_item_id'] ?? null);
                    if (! $current
                        || (! empty($item['raw_material_id']) && (int) $current->raw_material_id !== (int) $item['raw_material_id'])
                        || abs((float) $current->percentage - (float) $item['percentage']) > 0.00005) {
                        $compositionChanged = true;
                        break;
                    }
                }
            }

            if ($compositionChanged) {
                if (empty($validated['customer_id'])) {
                    throw ValidationException::withMessages(['customer_id' => 'Customer wajib diisi untuk revisi.']);
                }
                if (trim((string) ($validated['product_name'] ?? '')) === '') {
                    throw ValidationException::withMessages(['product_name' => 'Nama produk wajib diisi untuk revisi.']);
                }
            }
        }

        $isVat = $validated['vat_status'] === 'vat';
        try {
            $summary = HppCalculator::calculate(
                $snapshotItems,
                $isVat,
                (float) $validated['vat_percentage'],
                $validated['addition_input']
            );
        } catch (\InvalidArgumentException $exception) {
            throw ValidationException::withMessages(['addition_input' => $exception->getMessage()]);
        }
        $quotationVatEnabled = $validated['quotation_vat_status'] === 'vat';
        $quotationVatRate = (float) ($this->activeParameter('VAT_QUOTATION')?->value ?? 11);
        $quotationExtras = array_values($validated['quotation_extra_costs'] ?? []);
        $quotationRows = app(HppQuotationCalculator::class)->calculate(
            array_values($validated['quotation_rows'] ?? []),
            (float) $summary['final_price_per_gram'],
            app(HppQuotationCalculator::class)->operationalCosts(),
            $quotationExtras,
            $quotationVatEnabled ? $quotationVatRate : null,
            (float) $validated['quotation_loss_value']
        );

        $calculation = DB::transaction(function () use ($validated, $formula, $snapshotItems, $summary, $isVat, $existing, $quotationRows, $quotationExtras, $quotationVatEnabled, $quotationVatRate, $trialDetails, $compositionChanged) {
            if ($existing && $compositionChanged) {
                // Edit = revisi: formulasi trial baru + HPP baru. HPP dan formulasi lama tetap utuh.
                $source = HppCalculation::query()->whereKey($existing->id)->lockForUpdate()->firstOrFail();
                $newFormula = $this->createRevisionFormula($formula, $trialDetails, $validated);

                $calculation = HppCalculation::create([
                    'formula_id' => $newFormula->id,
                    'formula_number' => $newFormula->formula_no,
                    'hpp_no' => HppCalculation::nextHppNo(),
                    'quotation_no' => $this->nextQuotationNumber('CSR'),
                    'customer_id' => (int) $validated['customer_id'],
                    'quotation_vat_status' => $quotationVatEnabled ? 'vat' : 'non_vat',
                    'quotation_vat_percentage' => $quotationVatRate,
                    'revision_no' => ((int) $source->revision_no) + 1,
                    'vat_status' => $isVat ? 'vat' : 'non_vat',
                    'vat_percentage' => $validated['vat_percentage'],
                    'addition_input' => $validated['addition_input'],
                    'total_materials_cost' => $summary['total_materials_cost'],
                    'total_vat_amount' => $summary['total_vat_amount'],
                    'addition_amount' => $summary['addition_amount'],
                    'final_price_per_gram' => $summary['final_price_per_gram'],
                    'status' => 'draft',
                    'created_by' => auth()->id(),
                ]);
            } elseif ($existing) {
                // Komposisi tidak berubah: perbarui HPP di tempat (bukan revisi).
                $calculation = HppCalculation::query()->whereKey($existing->id)->lockForUpdate()->firstOrFail();
                $calculation->update([
                    'quotation_vat_status' => $quotationVatEnabled ? 'vat' : 'non_vat',
                    'quotation_vat_percentage' => $quotationVatRate,
                    'vat_status' => $isVat ? 'vat' : 'non_vat',
                    'vat_percentage' => $validated['vat_percentage'],
                    'addition_input' => $validated['addition_input'],
                    'total_materials_cost' => $summary['total_materials_cost'],
                    'total_vat_amount' => $summary['total_vat_amount'],
                    'addition_amount' => $summary['addition_amount'],
                    'final_price_per_gram' => $summary['final_price_per_gram'],
                    'status' => 'draft',
                    'approved_by' => null,
                    'approved_at' => null,
                ]);
                $calculation->items()->delete();
                $this->deleteQuotationPrices($calculation);
                $calculation->quotationRows()->delete();
                $calculation->quotationExtraCosts()->delete();
            } else {
                Formula::query()->whereKey($formula->id)->lockForUpdate()->firstOrFail();
                $revision = ((int) HppCalculation::query()
                    ->where('formula_number', $formula->formula_no)
                    ->max('revision_no')) + 1;

                $calculation = HppCalculation::create([
                    'formula_id' => $formula->id,
                    'formula_number' => $formula->formula_no,
                    'hpp_no' => HppCalculation::nextHppNo(),
                    'quotation_no' => $this->nextQuotationNumber(),
                    'quotation_vat_status' => $quotationVatEnabled ? 'vat' : 'non_vat',
                    'quotation_vat_percentage' => $quotationVatRate,
                    'revision_no' => $revision,
                    'vat_status' => $isVat ? 'vat' : 'non_vat',
                    'vat_percentage' => $validated['vat_percentage'],
                    'addition_input' => $validated['addition_input'],
                    'total_materials_cost' => $summary['total_materials_cost'],
                    'total_vat_amount' => $summary['total_vat_amount'],
                    'addition_amount' => $summary['addition_amount'],
                    'final_price_per_gram' => $summary['final_price_per_gram'],
                    'status' => 'draft',
                    'created_by' => auth()->id(),
                ]);
            }
            $calculation->items()->createMany($snapshotItems);
            foreach ($quotationExtras as $index => $extra) {
                $calculation->quotationExtraCosts()->create([
                    'name' => $extra['name'],
                    'price' => $extra['price'],
                    'qty' => $extra['qty'] ?? 1,
                    'netto_ml' => $extra['netto_ml'],
                    'sort_order' => $index,
                ]);
            }

            // Setiap baris rincian juga dicatat ke m_prices: context = formula, qty = MOQ, price = offer price.
            foreach ($quotationRows as $index => $row) {
                $price = Price::create([
                    'context_type' => Formula::class,
                    'context_id' => $calculation->formula_id,
                    'start_qty' => $row['moq'],
                    'end_qty' => $row['moq'],
                    'price' => $row['offer_price'],
                    'currency_code' => 'IDR',
                    'status' => 'active',
                    'created_by' => auth()->id(),
                    'updated_by' => auth()->id(),
                ]);

                $rowData = $row;
                unset($rowData['extra_prices']);
                $rowData['keterangan'] = trim((string) ($validated['quotation_rows'][$index]['keterangan'] ?? '')) ?: self::DEFAULT_KETERANGAN;

                $calculation->quotationRows()->create($rowData + [
                    'sort_order' => $index,
                    'price_id' => $price->id,
                ]);
            }

            return $calculation;
        });

        $message = $existing
            ? ($compositionChanged
                ? "Revisi HPP berhasil disimpan sebagai {$calculation->hpp_no} ({$calculation->quotation_no})."
                : 'Perhitungan HPP berhasil diperbarui. Status kembali menjadi Draft.')
            : 'Perhitungan HPP berhasil disimpan.';
        $showUrl = route('costing.hpp-calculations.show', $calculation);

        if ($request->expectsJson()) {
            return response()->json(['message' => $message, 'redirect_url' => $showUrl]);
        }

        return redirect($showUrl)->with('success', $message);
    }

    /**
     * Buat formulasi trial baru dari hasil edit HPP: header disalin dari formulasi sebelumnya,
     * customer/nama produk dari isian modal, formulator = user yang mengedit, komposisi = hasil edit.
     *
     * @param  array<int, array{ingredient_master_id:int, supplier_id:?int, percentage:float}>  $trialDetails
     */
    private function createRevisionFormula(Formula $original, array $trialDetails, array $validated): Formula
    {
        $user = auth()->user();

        $newFormula = $original->replicate(['formula_no', 'trial_no', 'status', 'total_percentage', 'created_by', 'updated_by']);

        // Revisi HPP membuat Sample Request baru bernomor CRSyy-Snnn (Customer Request Prices).
        $sourceRequest = $original->sampleRequest;
        if ($sourceRequest) {
            $newRequest = $sourceRequest->replicate(['no_request', 'status', 'created_by', 'updated_by']);
            $newRequest->no_request = \App\Models\SampleRequest::generateCustomerRequestPricesNumber();
            $newRequest->customer_id = (int) $validated['customer_id'];
            $newRequest->product_name = trim($validated['product_name']);
            $newRequest->status = 'release';
            $newRequest->created_by = $user->id;
            $newRequest->updated_by = $user->id;
            $newRequest->save();
            $newFormula->sample_request_id = $newRequest->id;
        }

        // Nomor formulasi memakai format yang sama (KODE/urut/trial/ddmmyy) dan melanjutkan urutan terakhir bulan ini.
        $companyCode = explode('/', (string) $original->formula_no)[0] ?: 'LBF';
        $numbers = Formula::generateFormulaNumber($companyCode, '1');
        $newFormula->formula_no = $numbers['formula_no'];
        $newFormula->trial_no = $numbers['trial_no'];
        $newFormula->sequence_no = $numbers['sequence_no'];
        $newFormula->trial_date = now();
        $newFormula->customer_id = (int) $validated['customer_id'];
        $newFormula->product_name = trim($validated['product_name']);
        $newFormula->formulator_id = $user->employee_id;
        $newFormula->status = 'draft';
        $newFormula->total_percentage = 0;
        $newFormula->created_by = $user->id;
        $newFormula->updated_by = null;
        $newFormula->save();

        $available = $original->details->values();
        foreach ($trialDetails as $row) {
            $matchKey = $available->search(fn ($detail) => (int) $detail->ingredient_master_id === (int) $row['ingredient_master_id']);
            $source = $matchKey !== false ? $available->pull($matchKey) : null;

            $detail = $source ? $source->replicate() : new \App\Models\FormulaDetail([
                'phase' => 'A',
                'ingredient_master_id' => $row['ingredient_master_id'],
                'supplier_id' => $row['supplier_id'],
            ]);
            $detail->formula_id = $newFormula->id;
            $detail->percentage = $row['percentage'];
            $detail->quantity_weighted = ($row['percentage'] / 100) * (float) $newFormula->netto;
            $detail->logged_at = now();
            $detail->save();
        }

        $newFormula->updateTotalPercentage();

        return $newFormula;
    }

    /**
     * Hapus harga m_prices yang dibuat dari rincian quotation sebuah HPP.
     */
    private function deleteQuotationPrices(HppCalculation $calculation): void
    {
        $priceIds = $calculation->quotationRows()->whereNotNull('price_id')->pluck('price_id');
        if ($priceIds->isNotEmpty()) {
            Price::query()->whereIn('id', $priceIds)->delete();
        }
    }

    /**
     * Nomor quotation dengan format CS/{urut 3 digit}/{ddmmyy}.
     * Urut reset setiap bulan (dihitung dari jumlah quotation yang dibuat di bulan berjalan).
     * Contoh: CS/015/051126 = urut ke-15, dibuat 05 November 2026.
     */
    private function nextQuotationNumber(string $prefix = 'CS'): string
    {
        $now = now();

        $lastSequence = HppCalculation::query()
            ->whereNotNull('quotation_no')
            ->whereBetween('created_at', [$now->copy()->startOfMonth(), $now->copy()->endOfMonth()])
            ->pluck('quotation_no')
            ->map(fn ($no) => (int) explode('/', $no)[1] ?? 0)
            ->max() ?? 0;

        $sequence = $lastSequence + 1;

        return sprintf('%s/%03d/%s', $prefix, $sequence, $now->format('dmy'));
    }

    public function edit(HppCalculation $hppCalculation)
    {
        return $this->create(request(), $hppCalculation);
    }

    public function show(HppCalculation $hppCalculation)
    {
        abort_unless(auth()->user()->can('view hpp calculations'), 403);

        $hppCalculation->load(['formula', 'items', 'creator', 'approver', 'quotationRows', 'quotationExtraCosts']);

        return view('pages.admin.costing.history.show', [
            'page' => 'Detail HPP',
            'calculation' => $hppCalculation,
        ]);
    }

    public function approve(HppCalculation $hppCalculation)
    {
        abort_unless(auth()->user()->can('approve hpp calculations'), 403);
        $updated = HppCalculation::query()
            ->whereKey($hppCalculation->id)
            ->where('status', '!=', 'approved')
            ->update([
                'status' => 'approved',
                'approved_by' => auth()->id(),
                'approved_at' => now(),
            ]);
        abort_if($updated === 0, 422, 'HPP ini sudah disetujui.');

        return back()->with('success', 'Perhitungan HPP berhasil disetujui.');
    }

    public function destroy(HppCalculation $hppCalculation)
    {
        abort_unless(auth()->user()->can('delete hpp calculations'), 403);

        if ($hppCalculation->is_locked) {
            return redirect()->route('costing.hpp-calculations.index')->with('error', "{$hppCalculation->hpp_no} terkunci dan tidak bisa dihapus.");
        }

        $usedInQuotations = $hppCalculation->quotationItems()
            ->with('quotation')
            ->get()
            ->pluck('quotation')
            ->filter()
            ->map(fn ($quotation) => $quotation->label())
            ->unique()
            ->values();

        if ($usedInQuotations->isNotEmpty()) {
            return redirect()->route('costing.hpp-calculations.index')
                ->with('error', "{$hppCalculation->hpp_no} tidak dapat dihapus karena masih dipakai pada quotation: {$usedInQuotations->implode(', ')}.");
        }

        DB::transaction(function () use ($hppCalculation) {
            $calculation = HppCalculation::query()->whereKey($hppCalculation->id)->lockForUpdate()->firstOrFail();
            $this->deleteQuotationPrices($calculation);
            $calculation->delete();
        });

        return redirect()->route('costing.hpp-calculations.index')->with('success', 'Perhitungan HPP berhasil dihapus.');
    }

    public function parameters(Request $request)
    {
        abort_unless(auth()->user()->can('manage costing parameters'), 403);

        if ($request->ajax()) {
            $parameters = CostingParameter::query()
                ->whereNotIn('code', ['PRICE_DIVISOR', 'DEFAULT_ADDITION'])
                ->orderBy('parameter_type')
                ->orderBy('name');

            return DataTables::of($parameters)
                ->addIndexColumn()
                ->addColumn('type_label', function (CostingParameter $parameter) {
                    $types = [
                        'tax' => 'Pajak',
                        'exchange_rate' => 'Kurs',
                        'operational_cost' => 'Biaya Operasional',
                        'quotation' => 'Quotation',
                    ];

                    return $types[$parameter->parameter_type] ?? $parameter->parameter_type;
                })
                ->addColumn('stage_label', function (CostingParameter $parameter) {
                    return [
                        'hpp' => 'HPP',
                        'quotation' => 'Penawaran',
                        'both' => 'Keduanya',
                    ][$parameter->application_stage] ?? '-';
                })
                ->addColumn('value_label', function (CostingParameter $parameter) {
                    $value = rtrim(rtrim(number_format((float) $parameter->value, 4, ',', '.'), '0'), ',');

                    return match ($parameter->parameter_type) {
                        'tax' => $value.'%',
                        'exchange_rate', 'operational_cost', 'quotation' => 'Rp '.$value,
                        default => $value,
                    };
                })
                ->addColumn('basis_quantity_label', function (CostingParameter $parameter) {
                    return $parameter->basis_quantity === null
                        ? '-'
                        : rtrim(rtrim(number_format((float) $parameter->basis_quantity, 4, ',', '.'), '0'), ',');
                })
                ->addColumn('status_label', function (CostingParameter $parameter) {
                    return $parameter->is_active
                        ? '<span class="label label-success">Aktif</span>'
                        : '<span class="label label-default">Nonaktif</span>';
                })
                ->addColumn('action', function (CostingParameter $parameter) {
                    $systemCodes = ['VAT_HPP', 'VAT_QUOTATION', 'PRICE_DIVISOR', 'DEFAULT_ADDITION'];
                    $payload = e(json_encode([
                        'id' => $parameter->id,
                        'code' => $parameter->code,
                        'name' => $parameter->name,
                        'parameter_type' => $parameter->parameter_type,
                        'application_stage' => $parameter->application_stage,
                        'value' => (float) $parameter->value,
                        'basis_quantity' => $parameter->basis_quantity === null ? null : (float) $parameter->basis_quantity,
                        'is_active' => (bool) $parameter->is_active,
                    ], JSON_UNESCAPED_UNICODE));

                    $actions = '<div class="btn-group">'
                        .'<button type="button" class="btn btn-warning btn-xs edit-parameter" data-parameter="'.$payload.'" title="Ubah"><i class="fa fa-edit"></i></button>'
                        .'<button type="button" class="btn btn-info btn-xs duplicate-parameter" data-parameter="'.$payload.'" title="Duplikat"><i class="fa fa-copy"></i></button>';

                    if (! in_array($parameter->code, $systemCodes, true)) {
                        $actions .= '<form action="'.route('costing.parameters.destroy', $parameter).'" method="POST" style="display:inline;" class="delete-parameter-form">'
                            .csrf_field()
                            .method_field('DELETE')
                            .'<button type="submit" class="btn btn-danger btn-xs delete-parameter" title="Hapus"><i class="fa fa-trash"></i></button>'
                            .'</form>';
                    }

                    return $actions.'</div>';
                })
                ->rawColumns(['status_label', 'action'])
                ->make(true);
        }

        return view('pages.admin.costing.parameters.index', [
            'page' => 'Parameter Biaya',
        ]);
    }

    public function storeParameter(Request $request)
    {
        abort_unless(auth()->user()->can('manage costing parameters'), 403);

        $validated = $this->validateParameter($request);
        CostingParameter::query()->create($validated);

        return response()->json(['message' => 'Parameter biaya berhasil ditambahkan.']);
    }

    public function updateParameter(Request $request, CostingParameter $costingParameter)
    {
        abort_unless(auth()->user()->can('manage costing parameters'), 403);

        $validated = $this->validateParameter($request, $costingParameter);
        $costingParameter->update($validated);

        return response()->json(['message' => 'Parameter biaya berhasil diperbarui.']);
    }

    public function destroyParameter(CostingParameter $costingParameter)
    {
        abort_unless(auth()->user()->can('manage costing parameters'), 403);
        abort_if(in_array($costingParameter->code, ['VAT_HPP', 'VAT_QUOTATION', 'PRICE_DIVISOR', 'DEFAULT_ADDITION'], true), 422, 'Parameter sistem tidak dapat dihapus.');

        $costingParameter->delete();

        return response()->json(['message' => 'Parameter biaya berhasil dihapus.']);
    }

    private function activeParameter(string $code): ?CostingParameter
    {
        $today = now()->toDateString();

        return CostingParameter::query()
            ->where('code', $code)
            ->where('is_active', true)
            ->where(fn ($query) => $query->whereNull('effective_from')->orWhereDate('effective_from', '<=', $today))
            ->where(fn ($query) => $query->whereNull('effective_to')->orWhereDate('effective_to', '>=', $today))
            ->orderByDesc('effective_from')
            ->first();
    }

    /**
     * Kurs dari Converter (kolom Rate Sell), mata uang asal -> IDR, berlaku hari ini.
     * Key: kode mata uang asal (mis. USD) => rate_sell.
     */
    private function activeExchangeRates(): Collection
    {
        $today = now()->toDateString();

        return Converter::query()
            ->with(['fromCurrency', 'toCurrency'])
            ->whereNotNull('rate_sell')
            ->whereDate('start_date', '<=', $today)
            ->where(fn ($query) => $query->whereNull('end_date')->orWhereDate('end_date', '>=', $today))
            ->whereHas('toCurrency', fn ($q) => $q->where('code', 'IDR'))
            ->orderByDesc('start_date')
            ->get()
            ->unique(fn (Converter $converter) => strtoupper((string) $converter->fromCurrency?->code))
            ->filter(fn (Converter $converter) => filled($converter->fromCurrency?->code))
            ->keyBy(fn (Converter $converter) => strtoupper($converter->fromCurrency->code));
    }

    private function priceInIdr(?Price $price, Collection $exchangeRates): ?float
    {
        if (! $price) {
            return null;
        }

        $currencyCode = strtoupper(trim((string) $price->currency_code));
        if ($currencyCode === '' || $currencyCode === 'IDR') {
            return (float) $price->price;
        }

        $converter = $exchangeRates->get($currencyCode);
        if (! $converter) {
            throw ValidationException::withMessages([
                'items' => "Kurs untuk mata uang {$currencyCode} ke IDR belum ada atau tidak berlaku hari ini. Periksa menu Converter (Rate Sell).",
            ]);
        }

        return round((float) $price->price * (float) $converter->rate_sell, 4);
    }

    private function validateParameter(Request $request, ?CostingParameter $parameter = null): array
    {
        $request->merge([
            'code' => strtoupper(trim((string) $request->input('code'))),
        ]);

        $systemCodes = ['VAT_HPP', 'VAT_QUOTATION', 'PRICE_DIVISOR', 'DEFAULT_ADDITION'];
        $validated = $request->validate([
            'code' => [
                'required',
                'string',
                'max:40',
                'regex:/^[A-Z0-9_-]+$/',
                Rule::unique('t_costing_parameters', 'code')->ignore($parameter?->id),
                ...($parameter && in_array($parameter->code, $systemCodes, true)
                    ? [Rule::in([$parameter->code])]
                    : []),
            ],
            'name' => ['required', 'string', 'max:100'],
            'parameter_type' => ['required', Rule::in(['tax', 'exchange_rate', 'operational_cost', 'quotation'])],
            'application_stage' => ['required', Rule::in(['hpp', 'quotation', 'both'])],
            'value' => ['required', 'numeric', 'min:0', 'max:99999999999999.9999'],
            'basis_quantity' => ['nullable', 'numeric', 'min:0', 'max:99999999999999.9999'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        if ($validated['parameter_type'] === 'tax' && $validated['value'] > 100) {
            throw ValidationException::withMessages(['value' => 'Nilai pajak tidak boleh lebih dari 100%.']);
        }

        $validated['is_active'] = $request->boolean('is_active');
        $validated['calculation_type'] = match ($validated['parameter_type']) {
            'tax' => 'percentage',
            'exchange_rate' => 'exchange_rate',
            'operational_cost', 'quotation' => 'fixed_amount',
        };
        $validated['value_text'] = null;
        $validated['currency_code'] = $validated['parameter_type'] === 'operational_cost' ? 'IDR' : null;
        $validated['target_currency_code'] = null;
        $validated['calculation_basis'] = $validated['parameter_type'] === 'operational_cost' ? 'per_product' : null;
        $validated['basis_quantity'] = $validated['parameter_type'] === 'operational_cost'
            ? ($validated['basis_quantity'] ?? null)
            : null;
        $validated['effective_from'] = null;
        $validated['effective_to'] = null;

        if ($parameter && in_array($parameter->code, ['VAT_HPP', 'VAT_QUOTATION'], true)) {
            $requiredStage = $parameter->code === 'VAT_HPP' ? 'hpp' : 'quotation';
            if ($validated['parameter_type'] !== 'tax' || $validated['application_stage'] !== $requiredStage) {
                throw ValidationException::withMessages([
                    'application_stage' => 'Jenis dan tahap parameter PPN bawaan tidak dapat diubah agar kalkulator HPP tetap menggunakan parameter yang benar.',
                ]);
            }
        }

        return $validated;
    }

    public function export(HppCalculation $hppCalculation, string $format)
    {
        abort_unless(auth()->user()->can('view hpp calculations'), 403);
        abort_unless(in_array($format, ['xlsx', 'pdf'], true), 404);

        $hppCalculation->load(['items', 'formula', 'quotationRows', 'quotationExtraCosts']);
        $filename = 'HPP_'.preg_replace('/[^A-Za-z0-9_-]/', '_', $hppCalculation->formula_number)
            .'_Rev'.$hppCalculation->revision_no;

        if ($format === 'xlsx') {
            $spreadsheet = new Spreadsheet;
            $sheet = $spreadsheet->getActiveSheet();
            $sheet->fromArray([['No', 'Bahan Baku', 'Supplier', 'Persentase (%)', 'Harga/kg', 'Harga/g', 'Total Harga']], null, 'A1');

            foreach ($hppCalculation->items as $index => $item) {
                $sheet->fromArray([[
                    $index + 1,
                    $item->raw_material_name,
                    $item->supplier_name,
                    (float) $item->percentage,
                    (float) $item->price_per_kg,
                    (float) $item->price_per_gram,
                    (float) $item->total_price,
                ]], null, 'A'.($index + 2));
            }

            $summaryRow = $hppCalculation->items->count() + 3;
            $sheet->fromArray([
                ['Total Biaya Bahan', (float) $hppCalculation->total_materials_cost],
                ['PPN ('.$hppCalculation->vat_percentage.'%)', (float) $hppCalculation->total_vat_amount],
                ['Pertambahan ('.$hppCalculation->addition_input.')', (float) $hppCalculation->addition_amount],
                ['HPP per gram', (float) $hppCalculation->final_price_per_gram],
            ], null, 'A'.$summaryRow);

            return response()->streamDownload(function () use ($spreadsheet) {
                (new Xlsx($spreadsheet))->save('php://output');
            }, $filename.'.xlsx', [
                'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            ]);
        }

        $pdf = new Fpdf('P', 'mm', 'A4');
        $pdf->SetMargins(10, 10, 10);
        $pdf->SetAutoPageBreak(true, 12);
        $pdf->AddPage();
        $num = fn ($v, $d = 4) => rtrim(rtrim(number_format((float) $v, $d, ',', '.'), '0'), ',');
        $encode = fn ($value) => iconv('UTF-8', 'Windows-1252//TRANSLIT', (string) $value);
        $pdf->SetFont('Arial', 'B', 14);
        $pdf->Cell(0, 9, $encode('Kalkulasi HPP - '.$hppCalculation->formula_number), 0, 1);
        $pdf->SetFont('Arial', '', 9);
        $pdf->Cell(0, 6, $encode('Nama Produk: '.($hppCalculation->formula?->product_name ?: '-')), 0, 1);
        $pdf->Cell(0, 6, $encode('Status: '.ucfirst($hppCalculation->status)), 0, 1);
        $pdf->Ln(3);
        $pdf->SetFont('Arial', 'B', 8);
        foreach ([['No', 10], ['Bahan Baku', 54], ['Supplier', 36], ['%', 16], ['Harga/kg', 26], ['Harga/g', 24], ['Total/g', 24]] as [$label, $width]) {
            $pdf->Cell($width, 7, $encode($label), 1);
        }
        $pdf->Ln();
        $pdf->SetFont('Arial', '', 8);
        foreach ($hppCalculation->items as $index => $item) {
            $cells = [
                [(string) ($index + 1), 10],
                [mb_substr($item->raw_material_name, 0, 31), 54],
                [mb_substr($item->supplier_name ?? '-', 0, 20), 36],
                [$num($item->percentage, 2), 16],
                [$num($item->price_per_kg, 2), 26],
                [$num($item->price_per_gram), 24],
                [$num($item->total_price), 24],
            ];
            foreach ($cells as [$value, $width]) {
                $pdf->Cell($width, 7, $encode($value), 1);
            }
            $pdf->Ln();
        }
        $pdf->Ln(4);
        foreach ([
            'Total biaya bahan' => $hppCalculation->total_materials_cost,
            'Total PPN' => $hppCalculation->total_vat_amount,
            'Pertambahan' => $hppCalculation->addition_amount,
            'HPP per gram' => $hppCalculation->final_price_per_gram,
        ] as $label => $value) {
            $pdf->Cell(105, 7, $encode($label), 0);
            $pdf->Cell(0, 7, $encode('Rp '.$num($value)), 0, 1);
        }

        $quotationRows = $hppCalculation->quotationRows;
        if ($quotationRows->isNotEmpty()) {
            $rupiah = fn ($v) => number_format(ceil((float) $v - 1e-9), 0, ',', '.');
            $showVat = $hppCalculation->quotation_vat_status === 'vat';
            $extraNames = $hppCalculation->quotationExtraCosts->pluck('name')->unique()->values();

            $columns = [['No', 8, 'C']];
            $columns[] = ['MOQ (pcs)', 1, 'R'];
            $columns[] = ['Netto (ml/gr)', 1, 'R'];
            $columns[] = ['Harga/gr', 1, 'R'];
            $columns[] = ['Jumlah Netto', 1, 'R'];
            $columns[] = ['Harga', 1, 'R'];
            foreach ($extraNames as $name) {
                $columns[] = [(string) $name, 1, 'R'];
            }
            $columns[] = ['Total Price', 1, 'R'];
            $columns[] = ['Offer Price', 1, 'R'];
            if ($showVat) {
                $columns[] = ['VAT', 1, 'R'];
                $columns[] = ['Inc VAT', 1, 'R'];
            }
            $columns[] = ['Keterangan', 2, 'L'];

            // Lebar total 190 mm (A4 portrait - margin); No tetap 8 mm, sisanya dibagi menurut bobot.
            $weightTotal = collect($columns)->skip(1)->sum(fn ($c) => $c[1]);
            $unit = (190 - 8) / max($weightTotal, 1);
            foreach ($columns as $i => $c) {
                $columns[$i][1] = $i === 0 ? 8 : $c[1] * $unit;
            }

            $pdf->Ln(6);
            $pdf->SetFont('Arial', 'B', 11);
            $pdf->Cell(0, 8, $encode('Rincian Harga per MOQ ('.($showVat ? 'VAT '.$num($hppCalculation->quotation_vat_percentage, 2).'%' : 'Non-VAT').')'), 0, 1);
            $pdf->SetFont('Arial', 'B', 6);
            foreach ($columns as [$label, $width]) {
                $pdf->Cell($width, 7, $encode(mb_substr($label, 0, max(4, (int) ($width / 1.3)))), 1, 0, 'C');
            }
            $pdf->Ln();
            $pdf->SetFont('Arial', '', 6.5);
            foreach ($quotationRows as $index => $row) {
                $values = [(string) ($index + 1), $rupiah($row->moq), $rupiah($row->netto_ml), $num($row->hpp_per_gram), $rupiah($row->jumlah_netto)];
                $values[] = $rupiah($row->harga);
                foreach ($extraNames as $name) {
                    $extra = $hppCalculation->quotationExtraCosts->first(fn ($e) => $e->name === $name && abs((float) $e->netto_ml - (float) $row->netto_ml) < 0.0001);
                    $values[] = $extra ? $rupiah($extra->price) : '-';
                }
                $values[] = $rupiah($row->total_price);
                $values[] = $rupiah($row->offer_price);
                if ($showVat) {
                    $values[] = $rupiah($row->vat_amount);
                    $values[] = $rupiah($row->offer_price_with_vat);
                }
                $values[] = (string) ($row->keterangan ?? '-');
                $lastIndex = count($columns) - 1;
                $keteranganWidth = $columns[$lastIndex][1];
                $wrap = function (string $text, float $width) use ($pdf, $encode): array {
                    $lines = [];
                    foreach (preg_split('/\r\n|\r|\n/', $text) as $paragraph) {
                        $current = '';
                        foreach (preg_split('/\s+/', trim($paragraph)) as $word) {
                            $candidate = $current === '' ? $word : $current.' '.$word;
                            if ($pdf->GetStringWidth($encode($candidate)) <= $width - 2) {
                                $current = $candidate;
                                continue;
                            }
                            if ($current !== '') {
                                $lines[] = $current;
                            }
                            // Kata tunggal yang lebih lebar dari kolom dipecah per karakter.
                            while ($pdf->GetStringWidth($encode($word)) > $width - 2 && mb_strlen($word) > 1) {
                                $cut = mb_strlen($word);
                                while ($cut > 1 && $pdf->GetStringWidth($encode(mb_substr($word, 0, $cut))) > $width - 2) {
                                    $cut--;
                                }
                                $lines[] = mb_substr($word, 0, $cut);
                                $word = mb_substr($word, $cut);
                            }
                            $current = $word;
                        }
                        $lines[] = $current;
                    }

                    return $lines;
                };
                $noteLines = $wrap($values[$lastIndex], $keteranganWidth);
                $lineHeight = 4;
                $rowHeight = max(7, count($noteLines) * $lineHeight + 3);

                if ($pdf->GetY() + $rowHeight > 285) {
                    $pdf->AddPage('P');
                }
                $x = $pdf->GetX();
                $y = $pdf->GetY();
                foreach ($columns as $i => [$label, $width, $align]) {
                    $pdf->Rect($x, $y, $width, $rowHeight);
                    if ($i === $lastIndex) {
                        $pdf->SetXY($x, $y + 1.5);
                        foreach ($noteLines as $line) {
                            $pdf->Cell($width, $lineHeight, $encode($line), 0, 2, 'L');
                        }
                    } else {
                        $pdf->SetXY($x, $y + ($rowHeight - 7) / 2);
                        $pdf->Cell($width, 7, $encode($values[$i]), 0, 0, $align);
                    }
                    $x += $width;
                }
                $pdf->SetXY(10, $y + $rowHeight);
            }
        }

        return response($pdf->Output('S'), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => (request()->boolean('download') ? 'attachment' : 'inline').'; filename="'.$filename.'.pdf"',
        ]);
    }
}
