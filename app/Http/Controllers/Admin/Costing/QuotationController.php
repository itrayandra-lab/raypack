<?php

namespace App\Http\Controllers\Admin\Costing;

use App\Http\Controllers\Controller;
use App\Models\Company;
use App\Models\Customer;
use App\Models\Employee;
use App\Models\HppCalculation;
use App\Models\Feedback;
use App\Models\PriceRequest;
use App\Models\Quotation;
use App\Models\QuotationItem;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Support\Str;
use Yajra\DataTables\Facades\DataTables;

class QuotationController extends Controller
{
    public function index(Request $request)
    {
        abort_unless(auth()->user()->can('view hpp calculations') || auth()->user()->can('create hpp calculations'), 403);

        if ($request->ajax()) {
            $query = Quotation::query()
                ->select('t_quotations.*')
                ->with('customer')
                ->withCount('items');

            if (!$request->filled('order.0.column')) {
                $query->orderByDesc('created_at')->orderByDesc('id');
            }

            return DataTables::eloquent($query)
                ->filter(function ($instance) use ($request) {
                    $search = $request->input('search.value');

                    if (blank($search)) {
                        return;
                    }

                    $instance->where(function ($q) use ($search) {
                        $q->where('quotation_no', 'like', "%{$search}%")
                            ->orWhere('status', 'like', "%{$search}%")
                            ->orWhereHas('customer', fn ($c) => $c->where('nama_customer', 'like', "%{$search}%"));
                    });
                })
                ->addIndexColumn()
                ->addColumn('label', fn ($q) => '<strong>' . e($q->label()) . '</strong>')
                ->addColumn('customer_name', fn ($q) => e($q->customer?->full_name ?? '-'))
                ->addColumn('status_label', fn ($q) => '<span class="label ' . ($q->status === 'approved' ? 'label-success' : 'label-warning') . '">'
                    . ($q->status === 'approved' ? 'Disetujui' : 'Draft') . '</span>')
                ->addColumn('tanggal', fn ($q) => $q->created_at->format('d/m/Y H:i'))
                ->addColumn('action', function ($q) {
                    $html = '<div class="btn-group">'
                        . '<button type="button" class="btn btn-default btn-xs dropdown-toggle" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">Aksi <span class="caret"></span></button>'
                        . '<ul class="dropdown-menu dropdown-menu-right">'
                        . '<li><a href="' . route('costing.quotations.show', $q) . '"><i class="fa fa-eye"></i> Detail</a></li>';

                    if ($q->status !== 'approved' && auth()->user()->can('edit quotations')) {
                        $html .= '<li><a href="' . route('costing.quotations.edit', $q) . '"><i class="fa fa-edit"></i> Edit</a></li>';
                    }

                    if ($q->status !== 'approved' && auth()->user()->can('delete quotations')) {
                        $html .= '<li role="separator" class="divider"></li>'
                            . '<li><a href="javascript:void(0);" class="text-danger btn-delete-quotation" data-url="' . route('costing.quotations.destroy', $q) . '"><i class="fa fa-trash"></i> Hapus</a></li>';
                    }

                    return $html . '</ul></div>';
                })
                ->rawColumns(['label', 'status_label', 'action'])
                ->make(true);
        }

        // Jumlah permintaan harga yang belum punya penawaran harga (tampil sebagai badge di tombol Permintaan Harga).
        $pendingPriceRequestCount = auth()->user()->can('view price requests')
            ? PriceRequest::whereNull('quotation_id')->count()
            : 0;

        return view('pages.admin.costing.quotations.index', [
            'page' => 'Quotation',
            'pendingPriceRequestCount' => $pendingPriceRequestCount,
        ]);
    }

    public function create()
    {
        abort_unless(auth()->user()->can('create hpp calculations'), 403);

        return $this->renderForm(null);
    }

    public function edit(Quotation $quotation)
    {
        abort_unless(auth()->user()->can('create hpp calculations'), 403);

        if ($quotation->isApproved()) {
            return redirect()->route('costing.quotations.show', $quotation)->with('error', 'Quotation sudah disetujui dan tidak bisa diedit.');
        }

        return $this->renderForm($quotation);
    }

    /** Urutan keterangan quotation: biaya pengiriman, PPN, kemasan primer, sekunder, stiker; sisanya alfabetis. */
    private function sortedQuotationNotes()
    {
        $order = ['pengiriman' => 1, 'ppn' => 2, 'primer' => 3, 'sekunder' => 4, 'stiker' => 5];

        return \App\Models\CostingParameter::where('parameter_type', 'quotation')
            ->where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'name'])
            ->sortBy(function ($note) use ($order) {
                foreach ($order as $keyword => $rank) {
                    if (str_contains(mb_strtolower($note->name), $keyword)) {
                        return $rank;
                    }
                }

                return 99;
            })
            ->values();
    }

    private function renderForm(?Quotation $quotation)
    {
        $hppOptions = HppCalculation::query()
            ->with('formula:id,product_name')
            ->orderByDesc('id')
            ->limit(500)
            ->get(['id', 'hpp_no', 'formula_number', 'formula_id', 'is_locked'])
            ->map(fn (HppCalculation $h) => [
                'id' => $h->id,
                'label' => ($h->hpp_no ?? 'HPP #' . $h->id) . ' - ' . $h->formula_number . ($h->formula?->product_name ? ' - ' . $h->formula->product_name : '') . ($h->is_locked ? ' (terkunci)' : ''),
            ])
            ->values();

        $quotation?->load(['customer', 'items']);

        return view('pages.admin.costing.quotations.create', [
            'page' => $quotation ? 'Edit Quotation ' . $quotation->label() : 'Buat Quotation',
            'hppOptions' => $hppOptions,
            'quotation' => $quotation,
            'companies' => Company::orderBy('nama')->get(['id', 'nama']),
            'quotationNotes' => $this->sortedQuotationNotes(),
            'initialNoteIds' => $quotation ? $quotation->notes->pluck('id')->values()->all() : [],
            'initialCompanyId' => $quotation?->company_id,
            'initialCustomer' => $quotation?->customer ? ['id' => $quotation->customer->id, 'text' => $quotation->customer->full_name] : null,
            'quotationType' => $quotation?->type ?? Quotation::TYPE_HPP,
            'quotationNo' => $quotation ? $quotation->label() : $this->nextQuotationNumber(),
            'initialHppIds' => $quotation && ! $quotation->isJasa() ? $quotation->items->pluck('hpp_calculation_id')->values() : [],
            'initialStatuses' => $quotation && ! $quotation->isJasa() ? $quotation->items->pluck('status', 'hpp_calculation_id')->all() : [],
            // Quotation jasa: item diisi manual.
            'initialItems' => $quotation && $quotation->isJasa()
                ? $quotation->items->map(fn (QuotationItem $i) => ['id' => $i->id, 'name' => $i->item_name, 'price' => (float) $i->price, 'keterangan' => $i->keterangan, 'status' => $i->status])->values()
                : [],
        ]);
    }

    /** Ubah quotation draft: customer dan daftar produk diganti sesuai form. */
    public function update(Request $request, Quotation $quotation)
    {
        abort_unless(auth()->user()->can('create hpp calculations'), 403);

        if ($quotation->isApproved()) {
            return back()->with('error', 'Quotation sudah disetujui dan tidak bisa diubah.');
        }

        $validated = $this->validateQuotationForm($request, $quotation->type);

        DB::transaction(function () use ($quotation, $validated) {
            $quotation->update(['customer_id' => $validated['customer_id'], 'company_id' => $validated['company_id']]);
            $quotation->notes()->sync($validated['notes'] ?? []);
            $this->syncQuotationItems($quotation, $validated['items']);
        });

        return redirect()->route('costing.quotations.show', $quotation)->with('success', 'Quotation diperbarui.');
    }

    /** @param  string|null  $lockedType  tipe quotation yang sudah ada (edit); null = ambil dari form */
    private function validateQuotationForm(Request $request, ?string $lockedType = null): array
    {
        $type = $lockedType ?? $request->input('type', Quotation::TYPE_HPP);
        $request->merge(['type' => $type]);
        $isJasa = $type === Quotation::TYPE_JASA;

        $rules = [
            'type' => ['required', Rule::in([Quotation::TYPE_HPP, Quotation::TYPE_JASA])],
            'customer_id' => ['required', 'integer', 'exists:m_customer,id'],
            'company_id' => ['required', 'integer', 'exists:m_company,id'],
            'notes' => ['nullable', 'array'],
            'notes.*' => ['integer', Rule::exists('t_costing_parameters', 'id')->where('parameter_type', 'quotation')],
            'items' => ['required', 'array', 'min:1', 'max:100'],
            'items.*.status' => ['nullable', Rule::in(['draft', 'disetujui', 'revisi'])],
        ];

        if ($isJasa) {
            // Quotation jasa: nama item, harga, keterangan manual.
            $rules += [
                'items.*.item_id' => ['nullable', 'integer'],
                'items.*.item_name' => ['required', 'string', 'max:255'],
                'items.*.price' => ['required', 'numeric', 'min:0', 'max:99999999999999'],
                'items.*.keterangan' => ['nullable', 'string', 'max:500'],
            ];
        } else {
            $rules += [
                'items.*.hpp_calculation_id' => ['required', 'integer', 'exists:t_hpp_calculations,id', 'distinct'],
                'items.*.item_code' => ['nullable', 'string', 'max:100'],
                'items.*.rows' => ['nullable', 'array', 'max:200'],
                'items.*.rows.*.id' => ['required', 'integer', 'exists:t_hpp_quotation_rows,id'],
                'items.*.rows.*.keterangan' => ['nullable', 'string', 'max:500'],
            ];
        }

        return $request->validate($rules, [
            'items.*.item_name.required' => 'Nama item wajib diisi.',
            'items.*.price.required' => 'Harga item wajib diisi.',
        ]);
    }

    /** Samakan item quotation dengan form: hapus yang hilang, tambah yang baru, simpan Ket (HPP) / data item (jasa). */
    private function syncQuotationItems(Quotation $quotation, array $items): void
    {
        $items = array_values($items);

        if ($quotation->isJasa()) {
            $keepIds = collect($items)->pluck('item_id')->filter()->map(fn ($id) => (int) $id);
            $quotation->items()->whereNotIn('id', $keepIds)->delete();

            foreach ($items as $i => $item) {
                $data = [
                    'item_name' => trim((string) $item['item_name']),
                    'price' => $item['price'],
                    'keterangan' => trim((string) ($item['keterangan'] ?? '')) ?: null,
                    'hpp_calculation_id' => null,
                    'sort_order' => $i + 1,
                    'status' => $item['status'] ?? 'draft',
                ];
                $existing = ! empty($item['item_id']) ? $quotation->items()->whereKey($item['item_id'])->first() : null;
                $existing ? $existing->update($data) : $quotation->items()->create($data);
            }

            return;
        }

        $keepIds = collect($items)->pluck('hpp_calculation_id')->map(fn ($id) => (int) $id);
        $quotation->items()->whereNotIn('hpp_calculation_id', $keepIds)->delete();

        foreach ($items as $i => $item) {
            $hpp = HppCalculation::findOrFail($item['hpp_calculation_id']);

            QuotationItem::updateOrCreate(
                ['quotation_id' => $quotation->id, 'hpp_calculation_id' => $hpp->id],
                ['item_code' => $item['item_code'] ?? null, 'keterangan' => null, 'sort_order' => $i + 1, 'status' => $item['status'] ?? 'draft']
            );

            if (! $hpp->is_locked) {
                foreach ($item['rows'] ?? [] as $row) {
                    $hpp->quotationRows()->whereKey($row['id'])->update([
                        'keterangan' => trim((string) ($row['keterangan'] ?? '')) ?: $this->defaultKeterangan(),
                    ]);
                }
            }
        }
    }

    /** Data baris harga per MOQ dari sebuah HPP, untuk form quotation. */
    public function hppRows(HppCalculation $hppCalculation)
    {
        abort_unless(auth()->user()->can('create hpp calculations'), 403);

        $hppCalculation->load('formula:id,product_name');

        return response()->json([
            'hpp_no' => $hppCalculation->hpp_no,
            'formula_number' => $hppCalculation->formula_number,
            'product_name' => $hppCalculation->formula?->product_name ?? '-',
            'is_locked' => (bool) $hppCalculation->is_locked,
            'rows' => $hppCalculation->quotationRows()->get()->map(fn ($row) => [
                'id' => $row->id,
                'moq' => (float) $row->moq,
                'netto_ml' => (float) $row->netto_ml,
                'offer_price' => (float) $row->offer_price,
                'keterangan' => $row->keterangan ?: $this->defaultKeterangan(),
            ])->values(),
        ]);
    }

    /**
     * Buat quotation beserta produknya. Keterangan per baris MOQ disimpan ke baris harga HPP
     * (hanya untuk HPP yang belum terkunci).
     */
    public function store(Request $request)
    {
        abort_unless(auth()->user()->can('create hpp calculations'), 403);

        // No Quotation boleh diisi manual (tahap migrasi); kosong = otomatis. Format CS/NNN/ddmmyy, unik.
        $request->merge(['quotation_no' => trim((string) $request->input('quotation_no'))]);
        $request->validate([
            'quotation_no' => ['nullable', 'string', 'max:30', 'regex:/^CS\/\d{3,}\/\d{6}$/', Rule::unique('t_quotations', 'quotation_no')->where('revision_no', 1)],
        ], [
            'quotation_no.regex' => 'Format No Quotation harus CS/NNN/ddmmyy, contoh CS/010/271126.',
            'quotation_no.unique' => 'No Quotation sudah dipakai.',
        ]);

        $validated = $this->validateQuotationForm($request);
        $quotationNo = $request->input('quotation_no') ?: $this->nextQuotationNumber();

        $quotation = DB::transaction(function () use ($validated, $quotationNo) {
            $quotation = Quotation::create([
                'quotation_no' => $quotationNo,
                'revision_no' => 1,
                'type' => $validated['type'],
                'customer_id' => $validated['customer_id'],
                'company_id' => $validated['company_id'],
                'status' => 'draft',
                'created_by' => auth()->id(),
            ]);

            $quotation->notes()->sync($validated['notes'] ?? []);
            $this->syncQuotationItems($quotation, $validated['items']);

            return $quotation;
        });

        return redirect()->route('costing.quotations.show', $quotation)->with('success', 'Quotation dibuat.');
    }

    public function show(Quotation $quotation)
    {
        abort_unless(auth()->user()->can('view hpp calculations') || auth()->user()->can('create hpp calculations'), 403);

        $quotation->load(['customer', 'company', 'items.hpp.formula', 'items.hpp.quotationRows']);

        $usedIds = $quotation->items->pluck('hpp_calculation_id')->filter()->values();
        $availableHpp = HppCalculation::query()
            ->whereNotIn('id', $usedIds)
            ->when($quotation->revision_no > 1, fn ($q) => $q->where('is_locked', false))
            ->orderByDesc('id')
            ->limit(200)
            ->get(['id', 'hpp_no', 'formula_number', 'is_locked']);

        return view('pages.admin.costing.quotations.show', [
            'page' => 'Quotation ' . $quotation->label(),
            'quotation' => $quotation,
            'availableHpp' => $availableHpp,
        ]);
    }

    /** Tambah HPP ke quotation draft. HPP terkunci hanya boleh di quotation baru (revisi 1), tidak di revisi. */
    public function addItem(Request $request, Quotation $quotation)
    {
        abort_unless(auth()->user()->can('create hpp calculations'), 403);

        if ($quotation->isApproved()) {
            return back()->with('error', 'Quotation sudah disetujui dan tidak bisa diubah.');
        }

        $validated = $request->validate([
            'hpp_calculation_id' => ['required', 'integer', 'exists:t_hpp_calculations,id'],
        ]);

        $hpp = HppCalculation::findOrFail($validated['hpp_calculation_id']);

        if ($quotation->revision_no > 1 && $hpp->is_locked) {
            return back()->with('error', "{$hpp->hpp_no} terkunci. Revisi quotation harus memakai salinan HPP.");
        }

        QuotationItem::firstOrCreate(
            ['quotation_id' => $quotation->id, 'hpp_calculation_id' => $hpp->id],
            ['sort_order' => (int) $quotation->items()->max('sort_order') + 1, 'keterangan' => $this->defaultKeterangan()]
        );

        return back()->with('success', "{$hpp->hpp_no} ditambahkan.");
    }

    /** Simpan Ket per baris MOQ untuk HPP yang ada di quotation draft (HPP terkunci tidak diubah). */
    public function updateRows(Request $request, Quotation $quotation)
    {
        abort_unless(auth()->user()->can('create hpp calculations'), 403);

        if ($quotation->isApproved()) {
            return back()->with('error', 'Quotation sudah disetujui dan tidak bisa diubah.');
        }

        $validated = $request->validate([
            'rows' => ['nullable', 'array', 'max:2000'],
            'rows.*.id' => ['required', 'integer', 'exists:t_hpp_quotation_rows,id'],
            'rows.*.keterangan' => ['nullable', 'string', 'max:500'],
        ]);

        $hppByRow = $quotation->items()->with('hpp.quotationRows')->get()
            ->filter(fn (QuotationItem $item) => $item->hpp)
            ->flatMap(fn (QuotationItem $item) => $item->hpp->quotationRows->mapWithKeys(fn ($row) => [$row->id => $item->hpp]));

        foreach ($validated['rows'] ?? [] as $row) {
            $hpp = $hppByRow->get($row['id']);
            if (! $hpp || $hpp->is_locked) {
                continue;
            }
            $hpp->quotationRows()->whereKey($row['id'])->update([
                'keterangan' => trim((string) ($row['keterangan'] ?? '')) ?: $this->defaultKeterangan(),
            ]);
        }

        return back()->with('success', 'Keterangan diperbarui.');
    }

    /** Hapus quotation draft beserta item dan keterangannya (HPP tidak ikut terhapus). Quotation yang sudah di-ACC tidak bisa dihapus. */
    public function destroy(Request $request, Quotation $quotation)
    {
        abort_unless(auth()->user()->can('delete quotations'), 403);

        if ($quotation->isApproved()) {
            $message = 'Quotation yang sudah disetujui tidak bisa dihapus.';

            return $request->expectsJson()
                ? response()->json(['message' => $message], 422)
                : back()->with('error', $message);
        }

        $label = $quotation->label();
        DB::transaction(function () use ($quotation) {
            $quotation->notes()->detach();
            $quotation->items()->delete();
            $quotation->delete();
        });

        $message = "Quotation {$label} dihapus.";

        return $request->expectsJson()
            ? response()->json(['message' => $message])
            : redirect()->route('costing.quotations.index')->with('success', $message);
    }

    public function removeItem(Quotation $quotation, QuotationItem $item)
    {
        abort_unless(auth()->user()->can('create hpp calculations'), 403);
        abort_if($quotation->isApproved() || $item->quotation_id !== $quotation->id, 403);

        $item->delete();

        return back()->with('success', 'Item dihapus dari quotation.');
    }

    /** ACC: quotation dikunci dan semua HPP di dalamnya ikut terkunci. */
    public function approve(Quotation $quotation)
    {
        abort_unless(auth()->user()->can('approve hpp calculations'), 403);

        if ($quotation->isApproved()) {
            return back()->with('error', 'Quotation sudah disetujui.');
        }
        if ($quotation->items()->count() === 0) {
            return back()->with('error', 'Quotation belum memiliki produk.');
        }

        DB::transaction(function () use ($quotation) {
            $now = now();
            $quotation->update([
                'status' => 'approved',
                'approved_at' => $now,
                'approved_by' => auth()->id(),
            ]);

            $hppIds = $quotation->items()->whereNotNull('hpp_calculation_id')->pluck('hpp_calculation_id');
            HppCalculation::whereIn('id', $hppIds)->update(['is_locked' => true, 'locked_at' => $now]);
        });

        return back()->with('success', 'Quotation disetujui. HPP di dalamnya sudah terkunci.');
    }

    /** Revisi: quotation baru (revisi +1) dengan salinan setiap HPP yang bisa diedit. */
    public function revise(Quotation $quotation)
    {
        abort_unless(auth()->user()->can('create hpp calculations'), 403);

        if (! $quotation->isApproved()) {
            return back()->with('error', 'Revisi hanya bisa dibuat dari quotation yang sudah disetujui.');
        }

        $newRevision = DB::transaction(function () use ($quotation) {
            $next = (int) Quotation::where('quotation_no', $quotation->quotation_no)->max('revision_no') + 1;

            $revision = Quotation::create([
                'quotation_no' => $quotation->quotation_no,
                'revision_no' => $next,
                'type' => $quotation->type ?: Quotation::TYPE_HPP,
                'customer_id' => $quotation->customer_id,
                'company_id' => $quotation->company_id,
                'status' => 'draft',
                'created_by' => auth()->id(),
            ]);

            foreach ($quotation->items()->with('hpp')->get() as $item) {
                // Item jasa disalin apa adanya; item HPP memakai salinan HPP baru.
                $copy = $item->isManual() ? null : $item->hpp->duplicateForRevision();
                QuotationItem::create([
                    'quotation_id' => $revision->id,
                    'item_name' => $item->item_name,
                    'price' => $item->price,
                    'hpp_calculation_id' => $copy?->id,
                    'item_code' => $item->item_code,
                    'keterangan' => $item->keterangan,
                    'sort_order' => $item->sort_order,
                ]);
            }

            return $revision;
        });

        return redirect()->route('costing.quotations.show', $newRevision)->with('success', 'Revisi quotation dibuat dengan salinan HPP baru.');
    }

    /** Buat (atau tampilkan) link persetujuan customer. Tidak perlu login. */
    public function share(Request $request, Quotation $quotation)
    {
        abort_unless(auth()->user()->can('create hpp calculations'), 403);

        if (! $quotation->share_token) {
            $quotation->update(['share_token' => (string) Str::uuid()]);
        }

        $shareUrl = route('public.quotation', $quotation->share_token);

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json(['share_url' => $shareUrl]);
        }

        return back()->with('share_url', $shareUrl);
    }

    /** Penandatangan surat penawaran: karyawan default (apt. Cahya Khairani Kusumawulan, M.Farm), cadangan pembuat quotation. */
    private function signerFor(Quotation $quotation): array
    {
        $signer = Employee::where('name', 'like', '%CAHYA KHAIRANI%')->first();

        return [
            $signer?->name ?? $quotation->creator?->employee?->name ?? $quotation->creator?->name ?? '-',
            $signer?->signature ?? $quotation->creator?->employee?->signature,
        ];
    }

    private function loadForPdf(Quotation $quotation): Quotation
    {
        abort_unless(auth()->user()->can('view hpp calculations') || auth()->user()->can('create hpp calculations'), 403);

        return $quotation->load(['customer', 'company', 'creator.employee', 'items.hpp.formula', 'items.hpp.quotationRows', 'notes']);
    }

    /** File PDF: tampil inline di tab baru (preview), unduh lewat viewer atau ?download=1. */
    public function pdf(Request $request, Quotation $quotation)
    {
        $this->loadForPdf($quotation);
        [$signerName, $signaturePath] = $this->signerFor($quotation);

        $pdf = new \App\Fpdf\QuotationPrintFpdf($quotation, $signerName, $signaturePath);
        $content = $pdf->build();

        return response($content, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => ($request->boolean('download') ? 'attachment' : 'inline') . '; filename="' . $pdf->getFilename() . '"',
        ]);
    }

    /** Halaman publik untuk customer: lihat quotation dan beri feedback per item. */
    public function publicPage(string $token)
    {
        $quotation = Quotation::where('share_token', $token)->firstOrFail();
        $quotation->load(['customer', 'company', 'creator.employee', 'items.hpp.formula', 'items.hpp.quotationRows']);

        $company = $quotation->company;
        $letterheadUrl = fn (?string $path) => $path ? asset('storage/' . ltrim(str_replace('storage/', '', $path), '/')) : null;

        [$signerName, $signaturePath] = $this->signerFor($quotation);

        $hexColor = ltrim((string) ($company?->color ?? ''), '#');
        $companyColor = preg_match('/^[0-9a-fA-F]{6}$/', $hexColor) ? '#' . $hexColor : '#005496';

        return view('pages.public.quotation', [
            'companyColor' => $companyColor,
            'quotation' => $quotation,
            'customerName' => $quotation->customer?->full_name ?? '',
            'companyName' => $company?->nama ?? '-',
            'cityDate' => 'Tangerang, ' . $quotation->created_at->locale('id')->isoFormat('D MMMM YYYY'),
            'letterheadHeader' => $letterheadUrl($company?->letterhead_portrait_header),
            'signerName' => $signerName,
            'signatureUrl' => $letterheadUrl($signaturePath),
        ]);
    }

    /** Feedback customer untuk satu item: Setuju (nama) atau Revisi (keterangan + nama). */
    public function publicFeedback(Request $request, string $token, QuotationItem $item)
    {
        $quotation = Quotation::where('share_token', $token)->firstOrFail();
        abort_unless($item->quotation_id === $quotation->id, 404);

        if ($quotation->isApproved()) {
            return back()->with('error', 'Quotation ini sudah dikonfirmasi dan tidak bisa diubah.');
        }

        if ($item->status === QuotationItem::STATUS_DISETUJUI) {
            return back()->with('error', 'Produk ini sudah disetujui dan tidak bisa diberi feedback lagi.');
        }

        $validated = $request->validate([
            'decision' => ['required', Rule::in(['setuju', 'revisi'])],
            'feedback_name' => ['required', 'string', 'max:100'],
            'feedback_note' => ['required_if:decision,revisi', 'nullable', 'string', 'max:1000'],
        ], [
            'feedback_name.required' => 'Nama wajib diisi.',
            'feedback_note.required_if' => 'Keterangan revisi wajib diisi.',
        ]);

        $note = $validated['decision'] === 'revisi' ? $validated['feedback_note'] : null;
        $item->update([
            'status' => $validated['decision'] === 'setuju' ? QuotationItem::STATUS_DISETUJUI : QuotationItem::STATUS_REVISI,
            'feedback_name' => $validated['feedback_name'],
            'feedback_note' => $note,
            'feedback_at' => now(),
        ]);

        // Salinan feedback juga disimpan di t_feedback agar bisa dipakai review HPP → marketing.
        Feedback::create([
            'type' => Feedback::TYPE_QUOTATION_ITEM,
            'quotation_id' => $quotation->id,
            'quotation_item_id' => $item->id,
            'decision' => $validated['decision'] === 'setuju' ? Feedback::DECISION_ACCEPTED : Feedback::DECISION_REVISION,
            'note' => $note,
            'reviewer_name' => $validated['feedback_name'],
        ]);

        return back()->with('success', $validated['decision'] === 'setuju'
            ? 'Terima kasih, produk ini sudah disetujui.'
            : 'Terima kasih, revisi Anda sudah kami terima.');
    }

    /**
     * Nomor quotation CS/NNN/ddmmyy. Urutan reset tiap bulan dan melanjutkan nomor terakhir pada bulan berjalan
     * (dihitung dari tanggal di dalam nomor, jadi nomor migrasi yang diinput manual ikut dilanjutkan).
     */
    private function nextQuotationNumber(): string
    {
        $now = now();
        $seq = Quotation::query()
            ->where('quotation_no', 'like', 'CS/%/__' . $now->format('my'))
            ->pluck('quotation_no')
            ->map(fn ($no) => (int) (explode('/', $no)[1] ?? 0))
            ->max() ?? 0;

        return sprintf('CS/%03d/%s', $seq + 1, $now->format('dmy'));
    }

    private function defaultKeterangan(): string
    {
        return 'bulk, filling, pack, labeling, inject BN ED, shrink, master box';
    }
}
